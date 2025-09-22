<?php

namespace App\Http\Controllers;

use App\Http\Controllers\QueryRespStatus;
use App\Jobs\PJSK\RequestSpineGateway;
use App\Jobs\PushDC;
use App\Models\Subscription;
use Illuminate\Http\Request;

class ApiController extends Controller
{

    public function RemoveSubById(Request $request)
    {
        $params = collect(get_params(request()->all(), null, [
            'sub_id:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('sub_id'))) {
            $subId = $params->get('sub_id');
            $sub = Subscription::withTrashed()->where('id', $subId)->first();
            if (!$sub->trashed()) {
                $sub->delete();
            }
            $resp_status = QueryRespStatus::Success;
        }

        $respData = [
            'status' => $resp_status,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function ReportSubFailed(Request $request)
    {
        $params = collect(get_params(request()->all(), null, [
            'sub_id:string',
            'code:string',
            'message:string',
        ]));

        $resp_status = QueryRespStatus::Failed;
        if (!empty($params->get('sub_id'))) {
            $subId = $params->get('sub_id');
            $code = $params->get('code');
            $message = $params->get('message');
            PushDC::dispatchSync("[ReportSubFailed] {$subId} (code: {$code}, message: {$message})");

            if ($code == 403 || $code == 404) {
                $sub = Subscription::withTrashed()->where('id', $subId)->first();
                if (!$sub->trashed()) {
                    $sub->delete();
                }
            }
            $resp_status = QueryRespStatus::Success;
        }

        $respData = [
            'status' => $resp_status,
        ];
        return $this->RESP->jsonResponseData(200, 'success', $respData);
    }

    public function RequestForSpineGateway(Request $request)
    {
        RequestSpineGateway::dispatch($request->input('asset_name'));
    }
}
