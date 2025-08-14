<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Order;
class PowerBIController extends Controller
{
    public function show()
{
    // Step 1: Get Azure AD token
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

    // Step 2: Get report info
    $reportResponse = Http::withToken($accessToken)
        ->get("https://api.powerbi.com/v1.0/myorg/groups/" . env('POWERBI_GROUP_ID') . "/reports/" . env('POWERBI_REPORT_ID'));

    $reportData = $reportResponse->json();
    $datasetId = $reportData['datasetId'] ?? null;
    $embedUrl  = $reportData['embedUrl'] ?? null;

    if (!$embedUrl) {
        abort(500, 'Failed to get report embed URL.');
    }

    $streamingDatasetUrl = env('POWERBI_STREAMING_DATASET_URL');

        $orders = Order::all();

        $rows = [];
        foreach ($orders as $order) {
            $rows[] = [
                "approve_qty"   => $order->approve_qty,
                "updated_at"     => $order->updated_at->toDateTimeString(),
                "user_id"        => $order->user_id,
                "created_at"     => $order->created_at->toDateTimeString(),
            ];
        }

        Http::post($streamingDatasetUrl, ["rows" => $rows]);

    // Step 3: Generate Embed Token
    $embedTokenResponse = Http::withToken($accessToken)
        ->post("https://api.powerbi.com/v1.0/myorg/groups/" . env('POWERBI_GROUP_ID') . "/reports/" . env('POWERBI_REPORT_ID') . "/GenerateToken", [
            'accessLevel' => 'View', // note capital V
            // 'datasets' => [['id' => $datasetId]], // only if you need it
        ]);

    $embedToken = $embedTokenResponse->json()['token'] ?? null;
    if (!$embedToken) {
        abort(500, 'Failed to get embed token.');
    }

    // Step 4: Pass to Blade
    return view('powerbi.embed', [
        'embedToken' => $embedToken,
        'embedUrl'   => $embedUrl,
        'reportId'   => env('POWERBI_REPORT_ID'),
    ]);
}
}
