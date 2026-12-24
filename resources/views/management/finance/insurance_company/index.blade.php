@extends('management.finance.insurance_shared._index', [
    'title' => 'Insurance Companies',
    'createRoute' => 'insurance-company.create',
    'createLabel' => 'Add Insurance Company',
    'listRoute' => 'get.insurance-company',
    'columns' => ['S no.', 'Insurance Company', 'Expense Account', 'Policies', 'Status', 'Action'],
])
