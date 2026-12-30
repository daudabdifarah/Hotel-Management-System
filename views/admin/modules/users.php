<?php
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'User Management'; $pageSubtitle = 'System users, roles and profile pictures'; $currentPage = 'users';
require_once FRONTEND_PATH . '/includes/admin/header.php';     // login + users.view required
require_once FRONTEND_PATH . '/includes/admin/crud.php';

crud_render([
  'module' => 'users', 'title' => 'User', 'label_key' => 'full_name',
  'self_id' => (int)$authUser['id'], 'no_self' => ['delete', 'deactivate', 'activate'],
  'columns' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar','sub'=>'email','image'=>'profile_picture'],
    ['key'=>'username','label'=>'Username'],
    ['key'=>'phone','label'=>'Phone'],
    ['key'=>'role','label'=>'Role','type'=>'pill'],
    ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'view' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar','image'=>'profile_picture'],
    ['key'=>'username','label'=>'Username'], ['key'=>'sex','label'=>'Sex'], ['key'=>'phone','label'=>'Phone'],
    ['key'=>'email','label'=>'Email'], ['key'=>'role','label'=>'Role','type'=>'pill'], ['key'=>'status','label'=>'Status','type'=>'status'],
  ],
  'filters' => ['role' => ROLES, 'status' => USER_STATUSES],
  'extra' => [
    ['key'=>'deactivate','icon'=>'bi-person-dash','title'=>'Deactivate','class'=>'btn-soft-warning','perm'=>'users.edit',
     'endpoint'=>'toggleUser','confirm'=>'Deactivate {name}? They will no longer be able to log in.','when'=>['field'=>'status','in'=>['Active']]],
    ['key'=>'activate','icon'=>'bi-person-check','title'=>'Activate','class'=>'btn-soft-success','perm'=>'users.edit',
     'endpoint'=>'toggleUser','confirm'=>'Activate {name}?','when'=>['field'=>'status','in'=>['Inactive']]],
    ['key'=>'password','icon'=>'bi-key','title'=>'Reset password','class'=>'btn-soft-info','perm'=>'users.edit','event'=>true],
  ],
  'fields' => [
    ['name'=>'full_name','placeholder'=>'e.g. Daud Abdi Farah','label'=>'Full name','required'=>true],
    ['name'=>'username','placeholder'=>'e.g. daud.abdi','label'=>'Username','required'=>true],
    ['name'=>'sex','placeholder'=>'Select sex...','label'=>'Sex','type'=>'select','options'=>['Male','Female'],'required'=>true],
    ['name'=>'phone','placeholder'=>'e.g. +252 61 234 5678','label'=>'Phone','type'=>'tel'],
    ['name'=>'email','placeholder'=>'name@example.com','label'=>'Email','type'=>'email'],
    ['name'=>'role','placeholder'=>'Select role...','label'=>'Role','type'=>'select','options'=>ROLES,'required'=>true,'hint'=>'Only one Admin is allowed.'],
    ['name'=>'password','placeholder'=>'At least 8 characters','label'=>'Password','type'=>'password','required'=>true,'add_only'=>true,'hint'=>'Only used when adding. Use "Reset password" later.'],
    ['name'=>'status','placeholder'=>'Select status...','label'=>'Status','type'=>'select','options'=>USER_STATUSES,'required'=>true],
    ['name'=>'profile_picture','label'=>'Profile picture','type'=>'file','col'=>12,'hint'=>'JPG, PNG or WebP, max 2 MB.'],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
