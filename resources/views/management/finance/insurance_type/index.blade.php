@extends('management.finance.insurance_shared._index', [
    'title' => 'Insurance Types',
    'createRoute' => 'insurance-type.create',
    'createLabel' => 'Create Insurance Type',
    'listRoute' => 'get.insurance-type',
    'columns' => ['S no.', 'Name', 'Description', 'Policies', 'Status', 'Action'],
])
