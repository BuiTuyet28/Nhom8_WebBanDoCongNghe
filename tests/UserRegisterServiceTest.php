<?php

use PHPUnit\Framework\TestCase;

final class UserRegisterServiceTest extends TestCase
{
    private function validInput()
    {
        return [
            "name" => "Nguyen Van A",
            "email" => "nguyenvana@gmail.com",
            "phone" => "0909000000",
            "password" => "123456",
            "confirm_password" => "123456"
        ];
    }

    public function testNameIsRequired()
    {
        $input = $this->validInput();
        $input["name"] = "";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("name", $errors);
    }

    public function testEmailIsRequired()
    {
        $input = $this->validInput();
        $input["email"] = "";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("email", $errors);
    }

    public function testEmailFormatIsInvalid()
    {
        $input = $this->validInput();
        $input["email"] = "email-sai-dinh-dang";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("email", $errors);
    }

    public function testPhoneIsRequired()
    {
        $input = $this->validInput();
        $input["phone"] = "";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("phone", $errors);
    }

    public function testPasswordIsRequired()
    {
        $input = $this->validInput();
        $input["password"] = "";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("password", $errors);
    }

    public function testPasswordMustContainAtLeastSixCharacters()
    {
        $input = $this->validInput();
        $input["password"] = "123";
        $input["confirm_password"] = "123";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("password", $errors);
    }

    public function testPasswordConfirmationIsRequired()
    {
        $input = $this->validInput();
        $input["confirm_password"] = "";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("confirm_password", $errors);
    }

    public function testPasswordConfirmationDoesNotMatch()
    {
        $input = $this->validInput();
        $input["confirm_password"] = "654321";

        $errors = UserRegisterService::validate($input);

        $this->assertArrayHasKey("confirm_password", $errors);
    }

    public function testNameOrEmailAlreadyExists()
    {
        $errors = UserRegisterService::validate($this->validInput(), true);

        $this->assertArrayHasKey("existing_user", $errors);
    }

    public function testValidInputHasNoErrors()
    {
        $errors = UserRegisterService::validate($this->validInput());

        $this->assertSame([], $errors);
    }
}
