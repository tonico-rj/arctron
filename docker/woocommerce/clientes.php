<?php

/**
 * Contas de clientes de demonstração (executado por `wp eval-file`). Todas usam
 * a senha `arctron123` e já têm CPF e endereço, então o checkout vem preenchido.
 * Idempotente: recria a senha e os dados se a conta já existir.
 */
const SENHA_DEMONSTRACAO = 'arctron123';

foreach (require __DIR__.'/clientes-demonstracao.php' as [$nome, $sobrenome, $email, $cpf, $cidade, $uf, $cep]) {
    $usuario = get_user_by('email', $email);
    $id = $usuario ? $usuario->ID : wc_create_new_customer($email, strtok($email, '@'), SENHA_DEMONSTRACAO);
    if (is_wp_error($id)) {
        WP_CLI::warning("{$email}: ".$id->get_error_message());
        continue;
    }

    wp_set_password(SENHA_DEMONSTRACAO, $id);
    $cliente = new WC_Customer($id);
    $cliente->set_first_name($nome);
    $cliente->set_last_name($sobrenome);
    $cliente->set_display_name("{$nome} {$sobrenome}");
    $endereco = [
        'first_name' => $nome,
        'last_name' => $sobrenome,
        'address_1' => 'Rua Exemplo, 100',
        'city' => $cidade,
        'state' => $uf,
        'postcode' => $cep,
        'country' => 'BR',
    ];
    foreach ($endereco as $campo => $valor) {
        $cliente->{"set_billing_{$campo}"}($valor);
        $cliente->{"set_shipping_{$campo}"}($valor);
    }
    $cliente->set_billing_email($email);
    // Mesma chave em que o checkout guarda o campo CPF (ver mu-plugin)
    $cliente->update_meta_data('_wc_other/arctron/cpf', $cpf);
    $cliente->save();

    WP_CLI::log(sprintf('    %s: %s', $usuario ? 'atualizado' : 'criado', $email));
}
