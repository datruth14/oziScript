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


function docs() {
    require "components/docs.php";
}


function components_page() {
    require "components/components_page.php";
}


function apis() {
    require "components/apis.php";
}


function architecture() {
    require "components/architecture.php";
}


function showcase() {
    require "components/showcase.php";
}


function blog() {
    require "components/blog.php";
}


function releases() {
    require "components/releases.php";
}


function community() {
    require "components/community.php";
}


function contributing() {
    require "components/contributing.php";
}


