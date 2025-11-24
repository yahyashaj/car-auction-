<?php

namespace app\components;

use Pusher\Pusher;
use Yii;
use yii\base\Component;

class PusherComponent extends Component
{
    public string $appId = '';
    public string $key = '';
    public string $secret = '';
    public string $cluster = 'mt1';
    private ?Pusher $client = null;

    public function trigger(string $channel, string $event, array $data = []): bool
    {
        if (!$this->key || !$this->secret || !$this->appId) {
            Yii::warning('Pusher credentials missing, skipping broadcast.', __METHOD__);
            return false;
        }

        if ($this->client === null) {
            $this->client = new Pusher(
                $this->key,
                $this->secret,
                $this->appId,
                [
                    'cluster' => $this->cluster,
                    'useTLS' => true,
                ]
            );
        }

        return $this->client->trigger($channel, $event, $data);
    }
}



