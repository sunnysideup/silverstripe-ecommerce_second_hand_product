<?php

namespace Sunnysideup\EcommerceSecondHandProduct\Model\Process;

use Override;
use Sunnysideup\Ecommerce\Interfaces\OrderStepInterface;
use Sunnysideup\Ecommerce\Model\Order;
use Sunnysideup\Ecommerce\Model\Process\OrderStep;
use Sunnysideup\EcommerceSecondHandProduct\Api\SecondHandProductActions;
use Sunnysideup\EcommerceSecondHandProduct\SecondHandProduct;

/**
 * Class \Sunnysideup\EcommerceSecondHandProduct\Model\Process\OrderStepRemoveSecondHandProduct
 *
 */
class OrderStepRemoveSecondHandProduct extends OrderStep implements OrderStepInterface
{
    private static $table_name = 'OrderStepRemoveSecondHandProduct';

    /**
     * The OrderStatusLog that is relevant to the particular step.
     * This step does not create any log entries, so there is none.
     *
     * @var string
     */
    protected $relevantLogEntryClassName = '';

    private static $defaults = [
        'CustomerCanEdit' => 0,
        'CustomerCanPay' => 0,
        'CustomerCanCancel' => 0,
        'Name' => 'Remove Second Hand Product',
        'Code' => 'REMOVE_SECOND_HAND_PRODUCT',
        'ShowAsInProcessOrder' => 1,
    ];

    #[Override]
    public function HideFromEveryone(): bool
    {
        return true;
    }

    /**
     * Can run this step once any items have been submitted.
     * makes sure the step is ready to run.... (e.g. check if the order is ready to be emailed as receipt).
     * should be able to run this function many times to check if the step is ready.
     *
     * @see Order::doNextStatus
     *
     * @return bool - true if the current step is ready to be run...
     */
    #[Override]
    public function initStep(Order $order): bool
    {
        return true;
    }

    /**
     * Add a member to the order - in case he / she is not a shop admin.
     *
     * @return bool - true if run correctly
     */
    #[Override]
    public function doStep(Order $order): bool
    {
        foreach ($order->Buyables() as $buyable) {
            if ($buyable && $buyable instanceof SecondHandProduct) {
                SecondHandProductActions::quick_disable($buyable, $order->MemberID);
                $buyable->doArchive();
            }
        }

        return true;
    }

    /**
     * Explains the current order step.
     *
     * @return string
     */
    #[Override]
    protected function myDescription()
    {
        return _t('OrderStep.REMOVESECONDHANDPRODUCT_DESCRIPTION', 'Remove second hand products once the sale has been confirmed.');
    }

    #[Override]
    protected function canBeDeferred(): bool
    {
        return true;
    }
}
