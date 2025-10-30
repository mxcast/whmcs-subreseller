<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

function mxcastsub_MetaData()
{
    return [
        "DisplayName" => "MxCast - Sub-Revenda",
        "APIVersion" => "1.0.0"
    ];
}

function mxcastsub_configoptions()
{

    $configarray = [
        'streams' => [
            'FriendlyName' => 'Streamings',
            'Type' => 'text',
            'Size' => '10',
            'Description' => '<br>(Número máximo de contas de streaming)'
        ],
        'listeners' => [
            'FriendlyName' => 'Ouvintes',
            'Type' => 'text',
            'Size' => '10',
            'Description' => '<br>(Número máximo de ouvintes)'
        ],
        'bitrate' => [
            'FriendlyName' => 'Bitrate',
            'Type' => 'dropdown',
            'Options' => '24,32,48,64,96,128,256,320',
            'Description' => '<br>(Taxa de transmissão em kbps permitido)'
        ],
        'disk' => [
            'FriendlyName' => 'Espaço AutoDJ',
            'Type' => 'text',
            'Size' => '10',
            'Description' => '<br>(Espaço reservado para o AutoDJ em MB. 0 desativa o AutoDJ)'
        ],
        'subresellers' => [
            'FriendlyName' => 'Sub-Revendas',
            'Type' => 'text',
            'Size' => '10',
            'Description' => '<br>(Número máximo de sub-revendas permitidos)'
        ]
    ];

    return $configarray;
}

function mxcastsub_adminlink($params)
{
    return '<a href="https://' . $params['serverhostname'] . '/admin" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-default">Acessar Painel</a>';
}

function mxcastsub_createaccount($params)
{
    // global $debug;

    try {
        // Verifica se a revenda já foi criada (domínio e e-mail válidos)
        if (
            !empty($params['domain']) &&
            !empty($params['username']) &&
            filter_var($params['username'], FILTER_VALIDATE_EMAIL)
        ) {
            return 'Esta revenda já foi criada.';
        }

        $password = substr(md5(time() . rand()), 0, 12);

        // Chamada à API do MXCast
        $response = mxcastsub_request('POST', '/reseller/sub-resellers', [
            'Authorization' => $params['serveraccesshash'],
            'json' => [
                'name' => $params['clientsdetails']['firstname'] . ' ' . $params['clientsdetails']['lastname'],
                'email' => $params['clientsdetails']['email'],
                'password' => $password,
                'max_streams' => (int) $params['configoption1'],
                'max_listeners' => (int) $params['configoption2'],
                'max_bitrate' => (int) $params['configoption3'],
                'disk_space' => (int) $params['configoption4'],
                'max_resellers' => (int) $params['configoption5']
            ]
        ]);

        // Validar resposta da API
        if (!isset($response['success']) || $response['success'] !== true || empty($response['data'])) {
            $message = isset($response['message']) ? $response['message'] : 'Erro ao criar conta: resposta inválida da API MxCast.';
            return $message;
        }

        $resellerTag = $response['data']['reseller_tag'];

        // Atualizar dados do serviço no WHMCS
        mxcastsub_update([
            'table' => 'tblhosting',
            'condition' => [
                'id' => $params['accountid']
            ],
            'data' => [
                'username' => $params['clientsdetails']['email'],
                'password' => encrypt($password),
                'domain' => $resellerTag
            ]
        ]);
    } catch (Exception $e) {
        return $e->getMessage();
    }
    return 'success';
}

function mxcastsub_suspendaccount($params)
{
    // global $debug;

    try {
        // Verifica se o domínio existe
        if (empty($params['domain'])) {
            return 'A revenda não está cadastrada.';
        }

        // Verifica o nome de usuário (e-mail)
        if (empty($params['username']) || !filter_var($params['username'], FILTER_VALIDATE_EMAIL)) {
            return 'O campo Nome de Usuário (e-mail) está vazio ou inválido.';
        }

        $resellerTag = $params['domain'];

        // Chamada à API do MXCast
        $response = mxcastsub_request('POST', "/reseller/sub-resellers/{$resellerTag}/suspend", [
            'Authorization' => $params['serveraccesshash']
        ]);

        // Validar resposta da API
        if (!isset($response['success']) || $response['success'] !== true) {
            $message = isset($response['message']) ? $response['message'] : 'Erro ao suspender conta: resposta inválida da API MxCast.';
            return $message;
        }
    } catch (Exception $e) {
        return $e->getMessage();
    }

    return 'success';
}

function mxcastsub_unsuspendaccount($params)
{
    // global $debug;

    try {
        // Verifica se o domínio existe
        if (empty($params['domain'])) {
            return 'A revenda não está cadastrada.';
        }

        // Verifica o nome de usuário (e-mail)
        if (empty($params['username']) || !filter_var($params['username'], FILTER_VALIDATE_EMAIL)) {
            return 'O campo Nome de Usuário (e-mail) está vazio ou inválido.';
        }

        $resellerTag = $params['domain'];

        // Chamada à API do MXCast
        $response = mxcastsub_request('POST', "/reseller/sub-resellers/{$resellerTag}/unsuspend", [
            'Authorization' => $params['serveraccesshash']
        ]);

        // Validar resposta da API
        if (!isset($response['success']) || $response['success'] !== true) {
            $message = isset($response['message']) ? $response['message'] : 'Erro ao cancelar a suspensão da conta: resposta inválida da API MxCast.';
            return $message;
        }
    } catch (Exception $e) {
        return $e->getMessage();
    }

    return 'success';
}

function mxcastsub_terminateaccount($params)
{
    // global $debug;

    try {
        // Verifica se o domínio existe
        if (empty($params['domain'])) {
            return 'A revenda não está cadastrada.';
        }

        // Verifica o nome de usuário (e-mail)
        if (empty($params['username']) || !filter_var($params['username'], FILTER_VALIDATE_EMAIL)) {
            return 'O campo Nome de Usuário (e-mail) está vazio ou inválido.';
        }

        $resellerTag = $params['domain'];

        // Chamada à API do MXCast
        $response = mxcastsub_request('DELETE', "/reseller/sub-resellers/{$resellerTag}", [
            'Authorization' => $params['serveraccesshash']
        ]);

        // Validar resposta da API
        if (!isset($response['success']) || $response['success'] !== true) {
            $message = isset($response['message']) ? $response['message'] : 'Erro ao excluir a conta: resposta inválida da API MxCast.';
            return $message;
        }

        // Limpa os dados do serviço no WHMCS
        mxcastsub_update([
            'table' => 'tblhosting',
            'condition' => [
                'id' => $params['accountid']
            ],
            'data' => [
                'username' => '',
                'password' => '',
                'domain' => ''
            ]
        ]);
    } catch (Exception $e) {
        return $e->getMessage();
    }

    return 'success';
}


/**
 * ===========================
 * FUNÇÕES PERSONALIZADAS MXCAST
 * ===========================
 */

function mxcastsub_request($method = 'GET', $service, $options = [])
{
    $url = 'https://api.mxcast.com.br' . $service;
    $ch = curl_init();

    $method = strtoupper($method);
    $headers = isset($options['headers']) ? $options['headers'] : [];
    $body = isset($options['json']) ? $options['json'] : (isset($options['form_params']) ? $options['form_params'] : null);
    $token = isset($options['Authorization']) ? $options['Authorization'] : null;

    // GET com query string
    if ($method === 'GET' && !empty($body)) {
        $url .= '?' . http_build_query($body);
        $body = null;
    }

    // Define método HTTP
    switch ($method) {
        case 'POST':
            curl_setopt($ch, CURLOPT_POST, true);
            break;
        case 'PUT':
        case 'PATCH':
        case 'DELETE':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            break;
    }

    // Corpo da requisição
    if (!empty($body)) {
        if (isset($options['json'])) {
            $bodyData = json_encode($body);
            $headers['Content-Type'] = 'application/json';
        } else {
            $bodyData = http_build_query($body);
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyData);
    }

    // Autorização
    if (!empty($token)) {
        $headers['Authorization'] = 'Bearer ' . $token;
    }

    // Formata headers
    $formattedHeaders = [];
    foreach ($headers as $key => $value) {
        $formattedHeaders[] = $key . ': ' . $value;
    }

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false, // use true em produção
        CURLOPT_HTTPHEADER => $formattedHeaders,
        CURLOPT_USERAGENT => 'WHMCS MxCast (' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . ')',
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        return ['success' => false, 'message' => 'Não foi possível se conectar à API MxCast.' . $error];
    }

    curl_close($ch);

    $result = json_decode($response, true);

    if (json_last_error() === JSON_ERROR_NONE) {
        return $result;
    }

    return [
        'success' => false,
        'message' => 'JSON Error: ' . json_last_error_msg()
    ];
}


function mxcastsub_update(array $params)
{
    $table = isset($params['table']) ? $params['table'] : null;
    $condition = isset($params['condition']) ? $params['condition'] : [];
    $data = isset($params['data']) ? $params['data'] : [];

    if (!$table || empty($condition) || empty($data)) {
        throw new InvalidArgumentException("Tabela, condição ou dados de atualização inválidos");
    }

    try {
        $affected = Capsule::table($table)->where($condition)->update($data);
        return $affected > 0;
    } catch (\Illuminate\Database\QueryException $e) {
        throw new RuntimeException("Erro ao atualizar dados: " . $e->getMessage());
    } catch (Exception $e) {
        throw new RuntimeException("Erro inesperado: " . $e->getMessage());
    }
}
