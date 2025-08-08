<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PowerBIController extends Controller
{
    public function show(){
        // Step 1: Get Azure AD access token
    $tokenResponse = Http::asForm()->post("https://login.microsoftonline.com/".env('POWERBI_TENANT_ID')."/oauth2/v2.0/token", [
        'grant_type'    => 'client_credentials',
        'client_id'     => env('POWERBI_CLIENT_ID'),
        'client_secret' => env('POWERBI_CLIENT_SECRET'),
        'scope'         => 'https://analysis.windows.net/powerbi/api/.default',
    ]);
    // dd($tokenResponse);

    $accessToken = $tokenResponse->json()['access_token'];

    // Step 2: Get Report info
    // $reportResponse = Http::withToken($accessToken)
    //     ->get("https://api.powerbi.com/v1.0/myorg/groups/".env('POWERBI_GROUP_ID')."/reports/".env('POWERBI_REPORT_ID'));


    $reportResponse = Http::withToken($accessToken)
        ->get("https://api.powerbi.com/v1.0/myorg/groups/43f6de93-8ae3-4c17-a1ed-d8b9f55d9ce7/reports/259a654a-8479-4b17-873c-4b476937f85f");

    $reportData = $reportResponse->json();
    $embedUrl   = $reportData['embedUrl'];

    // Step 3: Generate Embed Token
    $embedTokenResponse = Http::withToken($accessToken)
        ->post("https://api.powerbi.com/v1.0/myorg/groups/".env('POWERBI_GROUP_ID')."/reports/".env('POWERBI_REPORT_ID')."/GenerateToken", [
            'accessLevel' => 'view'
        ]);

    $embedToken = $embedTokenResponse->json()['token'];

    // Step 4: Pass data to Blade
    return view('powerbi.embed', [
        'embedData' => [
            'report_id'   => env('POWERBI_REPORT_ID'),
            'embed_url'   => $embedUrl,
            'embed_token' => $embedToken
        ]
    ]);
    }
}
