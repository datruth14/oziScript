<?php
//creating component homepage()
function homepage()
{
  //require "system_files/libraries/db_config.php";
  require "components/index.php";
}
function screen_404() {
    //require "system_files/libraries/db_config.php";
    require "components/404.php";
}


function widget() {
    //require "system_files/libraries/db_config.php";
    require "components/widget.php";
}


function api() {
    ApiDispatch();
}


function dashboard() {
    //require "system_files/libraries/db_config.php";
    require "components/dashboard.php";
}


