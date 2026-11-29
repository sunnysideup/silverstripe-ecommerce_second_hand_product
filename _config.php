<?php

use SilverStripe\Admin\CMSMenu;
use Sunnysideup\EcommerceSecondHandProduct\Cms\CMSPageAddControllerSecondHandProducts;

if (isset($_SERVER['REQUEST_URI']) && str_starts_with($_SERVER['REQUEST_URI'], '/admin/')) {
    CMSMenu::remove_menu_class(CMSPageAddControllerSecondHandProducts::class);
}
