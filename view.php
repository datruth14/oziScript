<?php
//creating component homepage()
function homepage()
{
  require "components/index.php";
}
function updates()
{
  require "components/updates.php";
}
function screen_404() {
    require "components/404.php";
}


function widget() {
    require "components/widget.php";
}


function api() {
    ApiDispatch();
}


function dashboard() {
    require "components/dashboard.php";
}


