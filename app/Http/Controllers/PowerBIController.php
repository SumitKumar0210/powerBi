<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Order;

class PowerBIController extends Controller
{
    public function show()
    {
        // Step 1: Get Azure AD Token
        $tokenResponse = Http::asForm()->post(
            "https://login.microsoftonline.com/" . env('POWERBI_TENANT_ID') . "/oauth2/v2.0/token",
            [
                'grant_type'    => 'client_credentials',
                'client_id'     => env('POWERBI_CLIENT_ID'),
                'client_secret' => env('POWERBI_CLIENT_SECRET'),
                'scope'         => 'https://analysis.windows.net/powerbi/api/.default',
            ]
        );

        $accessToken = $tokenResponse->json()['access_token'] ?? null;
        if (!$accessToken) {
            abort(500, 'Failed to get Azure AD access token.');
        }

        $groupId   = env('POWERBI_GROUP_ID');
        $reportId  = env('POWERBI_REPORT_ID');
        // $datasetName = "fms_order";
        $datasetName = "OrdersDataset";
        $tableName   = "Orders";

        // Step 2: Check if dataset exists
        $datasetsResponse = Http::withToken($accessToken)
            ->get("https://api.powerbi.com/v1.0/myorg/groups/$groupId/datasets");

        $datasets = $datasetsResponse->json()['value'] ?? [];
        $datasetId = null;

        foreach ($datasets as $ds) {
            if ($ds['name'] === $datasetName) {
                $datasetId = $ds['id'];
                break;
            }
        }

        // Step 3: If dataset not exists, create it
        if (!$datasetId) {
            $createDatasetResponse = Http::withToken($accessToken)->post(
                "https://api.powerbi.com/v1.0/myorg/groups/$groupId/datasets?defaultRetentionPolicy=basicFIFO",
                [
                    "name" => $datasetName,
                    "defaultMode" => "Push",
                    "tables" => [[
                        "name" => $tableName,
                        "columns" => [
                            ["name" => "approve_qty", "dataType" => "Int64"],
                            ["name" => "user_id", "dataType" => "Int64"],
                            ["name" => "created_at", "dataType" => "DateTime"],
                            ["name" => "updated_at", "dataType" => "DateTime"],
                        ]
                    ]]
                ]
            );

            $datasetId = $createDatasetResponse->json()['id'] ?? null;
            if (!$datasetId) {
                abort(500, 'Failed to create Power BI dataset.');
            }
        }

        // Step 4: Delete old rows from Push Dataset
        Http::withToken($accessToken)->delete(
            "https://api.powerbi.com/v1.0/myorg/groups/$groupId/datasets/$datasetId/tables/$tableName/rows"
        );

        // Step 5: Push fresh rows from Orders table
        $orders = Order::all();
        $rows = [];
        foreach ($orders as $order) {
            $rows[] = [
                "approve_qty" => (int) $order->approve_qty,
                "user_id"     => (int) $order->user_id,
                "created_at"  => $order->created_at->toDateTimeString(),
                "updated_at"  => $order->updated_at->toDateTimeString(),
            ];
        }

        if (!empty($rows)) {
            Http::withToken($accessToken)->post(
                "https://api.powerbi.com/v1.0/myorg/groups/$groupId/datasets/$datasetId/tables/$tableName/rows",
                [ "rows" => $rows ]
            );
        }

        // Step 6: Get Report Info
        $reportResponse = Http::withToken($accessToken)
            ->get("https://api.powerbi.com/v1.0/myorg/groups/$groupId/reports/$reportId");

        $reportData = $reportResponse->json();
        $embedUrl   = $reportData['embedUrl'] ?? null;

        if (!$embedUrl) {
            abort(500, 'Failed to get report embed URL.');
        }

        // Step 7: Generate Embed Token
        $embedTokenResponse = Http::withToken($accessToken)->post(
            "https://api.powerbi.com/v1.0/myorg/groups/$groupId/reports/$reportId/GenerateToken",
            [
                'accessLevel' => 'View',
                'datasets'    => [['id' => $datasetId]],
            ]
        );

        $embedToken = $embedTokenResponse->json()['token'] ?? null;
        if (!$embedToken) {
            abort(500, 'Failed to get embed token.');
        }

        // Step 8: Pass to Blade
        return view('powerbi.embed', [
            'embedToken' => $embedToken,
            'embedUrl'   => $embedUrl,
            'reportId'   => $reportId,
        ]);
    }
}
