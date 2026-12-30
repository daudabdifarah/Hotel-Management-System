<?php
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Customer Management'; $pageSubtitle = 'Guest profiles and contact details'; $currentPage = 'customers';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once FRONTEND_PATH . '/includes/admin/crud.php';

crud_render([
  'module' => 'customers', 'title' => 'Customer', 'label_key' => 'full_name',
  'columns' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar','sub'=>'email'],
    ['key'=>'sex','label'=>'Sex'], ['key'=>'phone','label'=>'Phone'], ['key'=>'address','label'=>'Address'],
  ],
  'view' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar'], ['key'=>'sex','label'=>'Sex'], ['key'=>'phone','label'=>'Phone'],
    ['key'=>'email','label'=>'Email'], ['key'=>'address','label'=>'Address'],
  ],
  'filters' => ['sex' => ['Male', 'Female']],
  'fields' => [
    ['name'=>'full_name','placeholder'=>'e.g. Ahmed Ali','label'=>'Full name','required'=>true],
    ['name'=>'sex','placeholder'=>'Select sex...','label'=>'Sex','type'=>'select','options'=>['Male','Female'],'required'=>true],
    ['name'=>'phone','placeholder'=>'e.g. +252 61 234 5678','label'=>'Phone','type'=>'tel'],
    ['name'=>'email','placeholder'=>'name@example.com','label'=>'Email','type'=>'email'],
    ['name'=>'address','placeholder'=>'Street, district, city','label'=>'Address','col'=>12],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
