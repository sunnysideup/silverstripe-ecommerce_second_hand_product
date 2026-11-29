<?php

namespace Sunnysideup\EcommerceSecondHandProduct\Cms;

use Override;
use SilverStripe\Admin\ModelAdmin;
use SilverStripe\CMS\Controllers\CMSMain;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldAddNewButton;
use SilverStripe\Forms\GridField\GridFieldDataColumns;
use SilverStripe\Forms\GridField\GridFieldExportButton;
use SilverStripe\Forms\GridField\GridFieldImportButton;
use SilverStripe\Security\SecurityToken;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Requirements;
use Sunnysideup\Ecommerce\Traits\EcommerceModelAdminTrait;
use Sunnysideup\EcommerceSecondHandProduct\Api\SecondHandProductActions;
use Sunnysideup\EcommerceSecondHandProduct\Forms\Gridfield\Configs\GridFieldEditOriginalPageConfigSecondHandPage;
use Sunnysideup\EcommerceSecondHandProduct\Model\SecondHandArchive;
use Sunnysideup\EcommerceSecondHandProduct\Model\SecondHandForSaleList;
use Sunnysideup\EcommerceSecondHandProduct\SecondHandProduct;
use Sunnysideup\EcommerceSecondHandProduct\SecondHandProductGroup;
use Sunnysideup\GoogleAddressField\GoogleAddressField;
use UndefinedOffset\SortableGridField\Forms\GridFieldSortableRows;

/**
 * Class \Sunnysideup\EcommerceSecondHandProduct\Cms\SecondHandProductAdmin
 *
 */
class SecondHandProductAdmin extends ModelAdmin
{
    use EcommerceModelAdminTrait;

    private static $menu_priority = 3.2;

    private static $url_segment = 'secondhandproducts';

    private static $menu_title = 'Second Hand';

    private static $managed_models = [
        'SecondHandProduct' => [
            'dataClass' => SecondHandProduct::class,
            'title' => 'Second Hand Products',
        ],
        SecondHandProductGroup::class,
        SecondHandArchive::class,
        SecondHandForSaleList::class,
        'RecentlySold' => [
            'dataClass' => SecondHandProduct::class,
            'title' => 'Recently Sold',
        ]
    ];

    private static $allowed_actions = [
        'editinsitetree',
        'ItemEditForm',
        'archive' => true,
        'restore' => true,
    ];

    /**
     * standard SS variable.
     *
     * @var string
     */
    private static $menu_icon = 'vendor/sunnysideup/ecommerce/client/images/icons/product-file.gif';

    #[Override]
    public function getEditForm($id = null, $fields = null)
    {
        foreach (GoogleAddressField::js_requirements() as $jsFile) {
            Requirements::javascript($jsFile);
        }

        $form = parent::getEditForm();
        if (singleton($this->modelClass) instanceof SecondHandProduct) {
            $gridField = $form->Fields()->dataFieldByName($this->sanitiseClassName($this->modelClass));
            if ($gridField && $gridField instanceof GridField) {
                $gridField->setConfig(GridFieldEditOriginalPageConfigSecondHandPage::create());
                $gridField->getConfig()->addComponent($exportButton = GridFieldExportButton::create('buttons-before-left'));
                $exportButton->setExportColumns(singleton($this->modelClass)->exportFields());
            }
        }

        if ($this->modelTab === 'RecentlySold') {
            $gridFieldName = 'RecentlySold';
            $gridField = $form->Fields()->fieldByName($gridFieldName);

            $config = $gridField->getConfig();
            $config->removeComponentsByType([
                GridFieldAddNewButton::class,
                GridFieldImportButton::class,
                GridFieldSortableRows::class
            ]);

            $dataColumns = $config->getComponentByType(GridFieldDataColumns::class);
            $dataColumns->setDisplayFields([
                'Title' => 'Title',
                'InternalItemID' => 'Code',
                'Price.Nice' => 'Price',
                'DateItemWasSold' => 'Date Item Was Sold',
            ]);

            $config->addComponent(RecentlySoldRestoreAction::create());
        }

        return $form;
    }

    public function doCancel($data, $form)
    {
        return $this->redirect(singleton(CMSMain::class)->Link());
    }

    public function archive($request)
    {
        if (! SecurityToken::inst()->checkRequest($request)) {
            return HTTPResponse::create('Invalid or missing security token', 403);
        }
        if (isset($_GET['productid'])) {
            $id = (int) $_GET['productid'];
            if ($id) {
                $product = SecondHandProduct::get_by_id($id);
                if (! $product || ! $product->canEdit() || ! $product->canDelete()) {
                    return HTTPResponse::create('You do not have permission to archive this product', 403);
                }
                $archivedProduct = SecondHandProductActions::archive($id);
                //after deleting the product redirect to the archived page
                if ($archivedProduct instanceof SecondHandArchive) {
                    $this->getResponse()->addHeader(
                        'X-Status',
                        rawurlencode(_t(
                            'CMSMain.RESTORED',
                            "Archived '{title}' successfully",
                            ['title' => $archivedProduct->Title]
                        ))
                    );
                    return Controller::curr()->redirect($archivedProduct->CMSEditLink());
                }
            }
        }

        return HTTPResponse::create('ERROR!', 400);
    }

    public function restore($request)
    {
        if (! SecurityToken::inst()->checkRequest($request)) {
            return HTTPResponse::create('Invalid or missing security token', 403);
        }
        if (isset($_GET['productid'])) {
            $id = (int) $_GET['productid'];
            if ($id) {
                $latestVersion = Versioned::get_latest_version(SiteTree::class, $id);
                if (! $latestVersion) {
                    return HTTPResponse::create("SiteTree #{$id} not found", 404);
                }
                if (! is_a($latestVersion->ClassName, SecondHandProduct::class, true)) {
                    return HTTPResponse::create("SiteTree #{$id} is not a second hand product", 400);
                }
                if (! $latestVersion->canEdit() || ! $latestVersion->canDelete()) {
                    return HTTPResponse::create('You do not have permission to restore this product', 403);
                }
                $restoredPage = SecondHandProductActions::restore($id);
                if ($restoredPage instanceof SiteTree) {
                    $this->getResponse()->addHeader(
                        'X-Status',
                        rawurlencode(_t(
                            'CMSMain.RESTORED',
                            "Restored '{title}' successfully",
                            ['title' => $restoredPage->Title]
                        ))
                    );
                    $cmsEditLink = $restoredPage->CMSEditLink();

                    return Controller::curr()->redirect($cmsEditLink);
                }

                return HTTPResponse::create(sprintf('Parent Page #%s is missing', $id), 400);
            }
        }

        return HTTPResponse::create('ERROR!', 400);
    }

    #[Override]
    public function getList()
    {
        $list = parent::getList();

        if ($this->modelTab === 'RecentlySold') {
            $list = $list->sort(['DateItemWasSold' => 'DESC']);
            $list = $list->filter(['AllowPurchase' => 0]);
        }

        return $list;
    }
}
