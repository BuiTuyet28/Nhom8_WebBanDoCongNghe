<?php

class UserRegisterService
{
    public static function validate($input, $isExistingUser = false)
    {
        $errors = [];

        $name = trim((string)($input["name"] ?? ""));
        $email = trim((string)($input["email"] ?? ""));
        $phone = trim((string)($input["phone"] ?? ""));
        $password = trim((string)($input["password"] ?? ""));
        $confirmPassword = trim((string)($input["confirm_password"] ?? ""));

        if ($name === "") {
            $errors["name"] = "Name is required";
        }

        if ($email === "") {
            $errors["email"] = "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Email format is invalid";
        }

        if ($phone === "") {
            $errors["phone"] = "Phone is required";
        }

        if ($password === "") {
            $errors["password"] = "Password is required";
        } elseif (strlen($password) < 6) {
            $errors["password"] = "Password must contain at least 6 characters";
        }

        if ($confirmPassword === "") {
            $errors["confirm_password"] = "Password confirmation is required";
        } elseif ($password !== $confirmPassword) {
            $errors["confirm_password"] = "Password confirmation does not match";
        }

        if (empty($errors) && $isExistingUser) {
            $errors["existing_user"] = "Name or email already exists";
        }

        return $errors;
    }
}
