<?php
require_once __DIR__ . '/../../../models/crud.php';
require_once __DIR__ . '/../../../config/config.php';
$pageTitle = 'Staff Management'; $pageSubtitle = 'Hotel employees and positions'; $currentPage = 'staff';
require_once FRONTEND_PATH . '/includes/admin/header.php';
require_once FRONTEND_PATH . '/includes/admin/crud.php';
require_once ROOT_PATH . '/models/staff.php';

$positions = staff_positions();
crud_render([
  'module' => 'staff', 'title' => 'Staff', 'label_key' => 'full_name',
  'columns' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar','sub'=>'email'],
    ['key'=>'sex','label'=>'Sex'], ['key'=>'phone','label'=>'Phone'],
    ['key'=>'position','label'=>'Position','type'=>'pill'],
    ['key'=>'salary','label'=>'Salary','type'=>'money'],
    ['key'=>'hire_date','label'=>'Hire Date','type'=>'date'],
  ],
  'view' => [
    ['key'=>'full_name','label'=>'Name','type'=>'avatar'], ['key'=>'sex','label'=>'Sex'], ['key'=>'phone','label'=>'Phone'], ['key'=>'email','label'=>'Email'],
    ['key'=>'position','label'=>'Position','type'=>'pill'], ['key'=>'salary','label'=>'Salary','type'=>'money'], ['key'=>'hire_date','label'=>'Hire Date','type'=>'date'],
  ],
  'filters' => ['position' => ['label'=>'Positions','options'=>$positions], 'sex' => ['Male','Female']],
  'fields' => [
    ['name'=>'full_name','placeholder'=>'e.g. Fadumo Nur','label'=>'Full name','required'=>true],
    ['name'=>'sex','placeholder'=>'Select sex...','label'=>'Sex','type'=>'select','options'=>['Male','Female'],'required'=>true],
    ['name'=>'phone','placeholder'=>'e.g. +252 61 234 5678','label'=>'Phone','type'=>'tel'], ['name'=>'email','placeholder'=>'name@example.com','label'=>'Email','type'=>'email'],
    ['name'=>'position','placeholder'=>'Select or type a position','label'=>'Position','list'=>['Manager','Receptionist','Accountant','Chef','Housekeeping','Security']],
    ['name'=>'salary','placeholder'=>'e.g. 500','label'=>'Salary','type'=>'number'], ['name'=>'hire_date','label'=>'Hire date','type'=>'date'],
  ],
]);
$extraScripts = [asset('js/crud.js')];
require_once FRONTEND_PATH . '/includes/admin/footer.php';
