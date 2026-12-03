<?php
// Superclasse que representa uma pessoa no sistema.
class Pessoa {
    public $nome;
    public $email;

    public function __construct($nome, $email) {
        $this->nome = $nome;
        $this->email = $email;
    }
}
?>