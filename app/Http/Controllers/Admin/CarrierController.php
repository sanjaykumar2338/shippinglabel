<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ShipEngine\ShipEngineClient;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Client\RequestException;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        $carriers = [];
        $error = null;

        try {
            $client = ShipEngineClient::make();
            $response = $client->listCarriers()->throw();
            $carriers = $response->json('carriers') ?? [];
        } catch (RequestException $exception) {
            $error = $exception->getMessage();
        } catch (\RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        return view('admin.carriers.index', compact('carriers', 'error'));
    }
}
