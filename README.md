# 🚀 CodeIgniter 3 HTTP Method Annotation Enforcer

> ✅ **Laravel-style `@Get`, `@Post`, `@Put`, `@Delete`, `@Patch`, `@Any` annotations for CodeIgniter 3 controllers — without routing changes or third-party libraries.**

Enforce HTTP method restrictions on your controller methods using simple docblock annotations — while keeping all your routing defined in `routes.php`. Perfect for RESTful APIs and clean controller design.

---

## 🌟 Features

- ✅ Restrict methods with `@Get`, `@Post`, `@Put`, `@Delete`, `@Patch`
- ✅ Allow multiple methods: `@Get @Post`
- ✅ Wildcard `@Any` — allow any HTTP method
- ✅ Works with **any route** defined in `routes.php`
- ✅ Zero dependencies — pure PHP + CodeIgniter 3
- ✅ Production-ready: CLI-safe, logs errors, skips missing files
- ✅ No routing changes required — drop-in hook

---

## 📦 Installation

### Step 1: Create Hook File

📁 `application/hooks/HttpMethodAnnotationEnforcer.php`

### Step 2: Update the hooks.php

📁 `application/config/hooks.php`

```php
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$config['enable_hooks'] = TRUE;

$hook['pre_controller'] = [
    'class'    => 'HttpMethodAnnotationEnforcer',
    'function' => 'enforce',
    'filename' => 'HttpMethodAnnotationEnforcer.php',
    'filepath' => 'hooks',
];

```

### 1. Single Method Restriction

```php
/**
 * @Get
 */
public function show($id)
{
    echo "Showing user {$id}";
}

```

→ Only allows GET requests. Any other method → 405 Method Not Allowed.

### 2. Multiple Methods

```php
/**
 * @Post @Put
 */
public function upsert()
{
    $method = $_SERVER['REQUEST_METHOD'];
    echo "{$method}: Creating or updating resource";
}
```

→ Allows both POST and PUT.

### 3. Allow Any Method

```php
/**
 * @Any
 */
public function debug()
{
    echo "Received " . $_SERVER['REQUEST_METHOD'];
}
```

→ Allows GET, POST, PUT, DELETE, OPTIONS, etc.

### 4. ❗ No Annotation? → GET Only (Secure Default!)
```php
public function legacy()
{
    echo "Any method allowed";
}
```

→ Only GET allowed — even though no annotation is present.<br />
→ Trying POST, PUT, etc. → 405 Method Not Allowed. Allowed: GET <br />

### 🧭 Routing (Unchanged)

```php
$route['api/user/(:num)'] = 'api/show/$1';       // → @Get
$route['api/save']        = 'api/upsert';        // → @Post @Put
$route['api/debug']       = 'api/debug';         // → @Any
$route['api/legacy']      = 'api/legacy';        // → unrestricted
```

### 🧪 Testing with cURL ###

curl -X GET http://yoursite.com/api/user/123<br />
→ "Showing user 123"

curl -X POST http://yoursite.com/api/save<br />
→ "POST: Creating or updating resource"

curl -X DELETE http://yoursite.com/api/save<br />
→ "Method Not Allowed: DELETE. Allowed methods: POST, PUT"

curl -X OPTIONS http://yoursite.com/api/debug<br />
→ "Received OPTIONS"

curl -X TRACE http://yoursite.com/api/legacy<br />
→ "Only GET method allowed"


### 🛡️ Safety & Edge Cases<br />
 ✅ CLI Safe — skips enforcement if $_SERVER['REQUEST_METHOD'] not set<br />
 ✅ File Safe — checks if controller file exists before loading<br />
 ✅ Method Safe — skips if method doesn’t exist<br />
 ✅ Logging — logs missing files or reflection errors<br />
 ✅ No Breaking — if anything fails, lets CodeIgniter handle 404<br />
