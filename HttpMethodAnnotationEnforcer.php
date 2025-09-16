<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Enforces HTTP method restrictions via controller method annotations.
 * Supports: @Get, @Post, @Put, @Delete, @Patch, @Any
 *
 * Usage in controller:
 *
 *     /**
 *      * @Get
 *      *\/
 *     public function show() { ... }
 *
 *     /**
 *      * @Post @Put
 *      *\/
 *     public function upsert() { ... }
 *
 *     /**
 *      * @Any
 *      *\/
 *     public function debug() { ... }  // Allows GET, POST, PUT, etc.
 */
class HttpMethodAnnotationEnforcer {

    public function enforce()
    {
        // Skip for CLI/internal requests
        if (!isset($_SERVER['REQUEST_METHOD'])) {
            return;
        }

        $CI =& get_instance();
        $router =& load_class('Router', 'core');

        $class = $router->class;
        $method = $router->method;

        // Skip if routing not resolved (e.g., 404)
        if (empty($class) || empty($method)) {
            return;
        }

        $controller_file = APPPATH . 'controllers/' . ucfirst($class) . '.php';

        // Load controller if not already loaded
        if (!class_exists($class)) {
            if (!file_exists($controller_file)) {
                log_message('debug', "Controller file not found: {$class}");
                return; // Let CI handle 404
            }
            require_once $controller_file;

            // Still not exists? Abort.
            if (!class_exists($class)) {
                log_message('error', "Class {$class} could not be loaded.");
                return;
            }
        }

        // Check if method exists
        if (!method_exists($class, $method)) {
            log_message('debug', "Method {$method} does not exist in {$class}.");
            return; // Let CI handle 404
        }

        try {
            $refMethod = new ReflectionMethod($class, $method);
            $docComment = $refMethod->getDocComment();

            if ($docComment === false) {
                return; // No docblock, skip enforcement
            }

            $requestMethod = $_SERVER['REQUEST_METHOD'];

            // Define supported annotations and their matching HTTP methods
            $annotations = [
                'Get'    => 'GET',
                'Post'   => 'POST',
                'Put'    => 'PUT',
                'Delete' => 'DELETE',
                'Patch'  => 'PATCH',
                'Options'=> 'OPTIONS',
                'Head'   => 'HEAD',
            ];

            $allowedMethods = [];

            // Check for @Any — allows any method
            if (preg_match('/@Any\b/', $docComment)) {
                return; // Skip enforcement — any method allowed
            }

            // Collect all allowed methods from annotations
            foreach ($annotations as $annotation => $httpMethod) {
                if (preg_match('/@' . preg_quote($annotation, '/') . '\b/', $docComment)) {
                    $allowedMethods[] = $httpMethod;
                }
            }

            // If any allowed methods found, enforce restriction
            if (!empty($allowedMethods)) {
                if (!in_array($requestMethod, $allowedMethods)) {
                    $allowedList = implode(', ', $allowedMethods);
                    show_error("Method Not Allowed: {$requestMethod}. Allowed methods: {$allowedList}", 405);
                    exit;
                }
            }

            // If no annotations found, do nothing — unrestricted

        } catch (ReflectionException $e) {
            log_message('error', "Reflection failed for {$class}::{$method} - " . $e->getMessage());
            return;
        }
    }
}