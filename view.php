<?php
//creating component homepage()
function homepage()
{
  //require "cores/cores_files/db_config.php";
  require "components/index.php";
}
function screen_404() {
    //require "cores/cores_files/db_config.php";
    require "components/404.php";
}


function widget() {
    //require "cores/cores_files/db_config.php";
    require "components/widget.php";
}


function api() {
    ApiDispatch();
}


function dashboard() {
    //require "cores/cores_files/db_config.php";
    require "components/dashboard.php";
}


