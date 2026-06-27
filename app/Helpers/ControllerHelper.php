<?php

namespace App\Helpers;

class ControllerHelper
{
    public static function currentController()
    {
        $action = request()->route()->getActionName();
        // Example: App\Http\Controllers\MenuItemController@update

        if (strpos($action, '@') !== false) {
            [$controller, $method] = explode('@', $action);
            return class_basename($controller); // MenuItemController
        }

        return null;
    }
}