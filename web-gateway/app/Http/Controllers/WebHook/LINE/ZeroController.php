<?php

namespace App\Http\Controllers\WebHook\LINE;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use LINE\Clients\MessagingApi\Api\MessagingApiApi;
use LINE\Clients\MessagingApi\Model\ReplyMessageRequest;
use LINE\Clients\MessagingApi\Model\ShowLoadingAnimationRequest;
use LINE\Clients\MessagingApi\Model\TextMessage;
use LINE\Constants\HTTPHeader;
use LINE\LINEBot;
use LINE\Parser\EventRequestParser;
use LINE\Parser\Exception\InvalidEventRequestException;
use LINE\Parser\Exception\InvalidSignatureException;
use LINE\Webhook\Model\MessageEvent;
use LINE\Webhook\Model\TextMessageContent;

class ZeroController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function callback(Request $request)
    {
        return abort(404);
        $requestBody = $request->getContent();
        $config = new \LINE\Clients\MessagingApi\Configuration();
        $bot = new MessagingApiApi(
            client: new \GuzzleHttp\Client(),
            config: $config,
        );
        $config->setAccessToken(getenv("BOT_LINE-TEST_ACCESS_TOKEN"));
        $channelSecret = config('services.line.channel_secret');
        $signature = $request->header(HTTPHeader::LINE_SIGNATURE);
        if (empty($signature)) {
            return abort(400, 'Bad Request');
        }

        // Check request with signature and parse request
        try {
            $secret = getenv("BOT_LINE-TEST_CHANNEL_SECRET");
            $parsedEvents = EventRequestParser::parseEventRequest($requestBody, $secret, $signature);
        } catch (InvalidSignatureException $e) {
            return abort(400, 'Invalid signature');
        } catch (InvalidEventRequestException $e) {
            return abort(400, "Invalid event request");
        }
        foreach ($parsedEvents->getEvents() as $event) {
            if (!($event instanceof MessageEvent)) {
                continue;
            }

            $message = $event->getMessage();
            if (!($message instanceof TextMessageContent)) {
                continue;
            }

            $replyText = $message->getText();
            if($replyText == "test"){
                $bot->showLoadingAnimation(new ShowLoadingAnimationRequest([
                    'chatId' => $event->getSource()['userId'],
                    "loadingSeconds" => 5
                ]));
            }
        }
        return response('OK');
        
        $client = new \GuzzleHttp\Client();
        $config->setAccessToken('<channel access token>');
        $messagingApi = new \LINE\Clients\MessagingApi\Api\MessagingApiApi(
        client: $client,
        config: $config,
        );
        
        $message = new TextMessage(['type' => 'text','text' => 'hello!']);
        $request = new ReplyMessageRequest([
            'replyToken' => '<reply token>',
            'messages' => [$message],
        ]);
        $response = $messagingApi->replyMessage($request);
    }
}
