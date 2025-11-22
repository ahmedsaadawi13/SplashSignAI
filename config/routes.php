// FILE: /config/routes.php
<?php

// Auth Routes
$router->get('/', 'AuthController@showLogin');
$router->get('/auth/login', 'AuthController@showLogin');
$router->post('/auth/login', 'AuthController@login');
$router->get('/auth/logout', 'AuthController@logout');
$router->get('/auth/register', 'AuthController@showRegister');
$router->post('/auth/register', 'AuthController@register');

// Dashboard
$router->get('/dashboard', 'DashboardController@index');

// Envelopes
$router->get('/envelopes', 'EnvelopeController@index');
$router->get('/envelopes/create', 'EnvelopeController@create');
$router->post('/envelopes', 'EnvelopeController@store');
$router->get('/envelopes/{id}', 'EnvelopeController@show');
$router->post('/envelopes/{id}/send', 'EnvelopeController@send');

// Templates
$router->get('/templates', 'TemplateController@index');
$router->get('/templates/create', 'TemplateController@create');
$router->post('/templates', 'TemplateController@store');

// Users
$router->get('/users', 'UserController@index');
$router->post('/users', 'UserController@store');

// Tenants
$router->get('/tenants', 'TenantController@index');
$router->get('/tenant/settings', 'TenantController@settings');
$router->post('/tenant/settings', 'TenantController@updateSettings');

// Workflows
$router->get('/workflows', 'WorkflowController@index');

// Webhooks
$router->get('/webhooks', 'WebhookController@index');
$router->post('/webhooks', 'WebhookController@store');

// Subscription & Billing
$router->get('/subscription', 'SubscriptionController@index');
$router->get('/billing', 'BillingController@index');

// Signing Routes (No Auth Required)
$router->get('/sign/{envelope_id}/{token}', 'SignController@index');
$router->post('/sign/{envelope_id}/{token}', 'SignController@submit');
$router->post('/sign/{envelope_id}/{token}/decline', 'SignController@decline');

// API Routes
$router->post('/api/envelopes/create-from-template', 'ApiController@createEnvelope');
$router->get('/api/envelopes/{envelope_number}', 'ApiController@getEnvelope');
$router->get('/api/envelopes', 'ApiController@listEnvelopes');
$router->post('/api/documents/upload-for-extraction', 'ApiController@uploadForExtraction');
