<?php

  namespace App\DTO;

  use Symfony\Component\Validator\Constraints as Assert;

  class CreateUserRequest
  {
    /**
     * @Assert\NotBlank
     * @Assert\Type("string")
     * @Assert\Length(max=8)
     */
    public $login;

    /**
     * @Assert\NotBlank
     * @Assert\Type("string")
     * @Assert\Length(max=8)
     */
    public $phone;

    /**
     * @Assert\NotBlank
     * @Assert\Type("string")
     * @Assert\Length(max=8)
     */
    public $pass;
  }