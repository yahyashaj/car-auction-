<?php

namespace app\commands;

use Yii;
use yii\console\Controller;

class RbacController extends Controller
{
    public function actionInit(): int
    {
        $auth = Yii::$app->authManager;
        $auth->removeAll();

        $manageAuction = $auth->createPermission('manageAuction');
        $manageAuction->description = 'Create and manage own auctions';
        $auth->add($manageAuction);

        $approveAuction = $auth->createPermission('approveAuction');
        $approveAuction->description = 'Approve or reject auctions';
        $auth->add($approveAuction);

        $placeBid = $auth->createPermission('placeBid');
        $placeBid->description = 'Place bids';
        $auth->add($placeBid);

        $userRole = $auth->createRole('user');
        $auth->add($userRole);
        $auth->addChild($userRole, $manageAuction);
        $auth->addChild($userRole, $placeBid);

        $adminRole = $auth->createRole('admin');
        $auth->add($adminRole);
        $auth->addChild($adminRole, $userRole);
        $auth->addChild($adminRole, $approveAuction);

        $this->stdout("RBAC roles created.\n");
        return Controller::EXIT_CODE_NORMAL;
    }
}



