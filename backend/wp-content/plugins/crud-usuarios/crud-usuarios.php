<?php
if (!defined('ABSPATH')) exit;

/**
 * Plugin CRUD de Usuarios - WordPress REST API
 * Endpoints: GET/POST /wp-json/crud/v1/usuarios
 *            PUT/DELETE /wp-json/crud/v1/usuarios/<id>
 *
 * A API fica acessivel diretamente em:
 *   http://localhost:8080/wp-json/crud/v1/usuarios
 *
 * E tambem via proxy do frontend em:
 *   http://localhost:3000/api/usuarios
 */
class CRUD_Usuarios_Plugin {

    public function __construct() {
        add_action('init', array($this, 'registrar_post_type'));
        add_action('rest_api_init', array($this, 'registrar_endpoints'));
        add_action('init', array($this, 'tratar_options'));
        add_filter('rest_pre_serve_request', array($this, 'adicionar_cors'), 10, 4);
    }

    public function registrar_post_type() {
        register_post_type('usuario', array(
            'labels' => array(
                'name' => 'Usuarios',
                'singular_name' => 'Usuario',
                'add_new' => 'Adicionar Novo',
                'add_new_item' => 'Adicionar Novo Usuario',
                'edit_item' => 'Editar Usuario',
                'all_items' => 'Todos os Usuarios',
            ),
            'public' => false,
            'show_ui' => true,
            'show_in_rest' => true,
            'rest_base' => 'usuarios',
            'menu_icon' => 'dashicons-groups',
            'supports' => array('title'),
        ));
    }

    /**
     * Trata requisicoes OPTIONS para CORS preflight
     */
    public function tratar_options() {
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
            header('Access-Control-Max-Age: 86400');
            status_header(200);
            exit();
        }
    }

    /**
     * Adiciona headers CORS em todas as respostas da REST API
     */
    public function adicionar_cors($served, $result, $request, $server) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        return $served;
    }

    public function registrar_endpoints() {
        register_rest_route('crud/v1', '/usuarios', array(
            'methods' => 'GET',
            'callback' => array($this, 'listar_usuarios'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route('crud/v1', '/usuarios', array(
            'methods' => 'POST',
            'callback' => array($this, 'criar_usuario'),
            'permission_callback' => '__return_true',
        ));
        register_rest_route('crud/v1', '/usuarios/(?P<id>\d+)', array(
            'methods' => 'PUT',
            'callback' => array($this, 'atualizar_usuario'),
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    },
                ),
            ),
        ));
        register_rest_route('crud/v1', '/usuarios/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'deletar_usuario'),
            'permission_callback' => '__return_true',
            'args' => array(
                'id' => array(
                    'validate_callback' => function($param) {
                        return is_numeric($param) && $param > 0;
                    },
                ),
            ),
        ));
    }

    /**
     * Formata um post para o formato da resposta da API
     */
    private function formatar_usuario($post) {
        return array(
            'id' => $post->ID,
            'nome' => $post->post_title,
            'email' => get_post_meta($post->ID, 'email', true),
            'cpf' => get_post_meta($post->ID, 'cpf', true),
            'dataNascimento' => get_post_meta($post->ID, 'data_nascimento', true),
            'avatar' => get_post_meta($post->ID, 'avatar', true),
            'criadoEm' => get_the_date('d/m/Y', $post->ID),
        );
    }

    /**
     * GET /wp-json/crud/v1/usuarios
     * Retorna todos os usuarios cadastrados
     */
    public function listar_usuarios($request) {
        $query = new WP_Query(array(
            'post_type' => 'usuario',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC',
        ));

        $usuarios = array();
        foreach ($query->posts as $post) {
            $usuarios[] = $this->formatar_usuario($post);
        }

        return rest_ensure_response($usuarios);
    }

    /**
     * POST /wp-json/crud/v1/usuarios
     * Cria um novo usuario
     */
    public function criar_usuario($request) {
        $params = $request->get_json_params();

        if (empty($params['nome'])) {
            return new WP_Error('nome_vazio', 'Nome e obrigatorio', array('status' => 400));
        }

        $post_id = wp_insert_post(array(
            'post_title' => sanitize_text_field($params['nome']),
            'post_type' => 'usuario',
            'post_status' => 'publish',
        ));

        if (is_wp_error($post_id)) {
            return new WP_Error('erro_criar', 'Erro ao criar usuario', array('status' => 500));
        }

        // Salva cada campo como post meta
        if (!empty($params['email'])) {
            update_post_meta($post_id, 'email', sanitize_email($params['email']));
        }
        if (!empty($params['senha'])) {
            update_post_meta($post_id, 'senha', wp_hash_password($params['senha']));
        }
        if (!empty($params['cpf'])) {
            update_post_meta($post_id, 'cpf', sanitize_text_field($params['cpf']));
        }
        if (!empty($params['dataNascimento'])) {
            update_post_meta($post_id, 'data_nascimento', sanitize_text_field($params['dataNascimento']));
        }
        if (!empty($params['avatar'])) {
            update_post_meta($post_id, 'avatar', esc_url_raw($params['avatar']));
        }

        $post = get_post($post_id);
        return rest_ensure_response(array(
            'data' => $this->formatar_usuario($post),
            'mensagem' => 'Usuario criado com sucesso',
        ), 201);
    }

    /**
     * PUT /wp-json/crud/v1/usuarios/<id>
     * Atualiza um usuario existente
     */
    public function atualizar_usuario($request) {
        $id = $request['id'];
        $params = $request->get_json_params();
        $post = get_post($id);

        if (!$post || $post->post_type !== 'usuario') {
            return new WP_Error('nao_encontrado', 'Usuario nao encontrado', array('status' => 404));
        }

        if (!empty($params['nome'])) {
            wp_update_post(array(
                'ID' => $id,
                'post_title' => sanitize_text_field($params['nome']),
            ));
        }

        // Mapeia chaves do frontend para chaves do meta
        $campos = array(
            'email' => 'email',
            'cpf' => 'cpf',
            'dataNascimento' => 'data_nascimento',
            'avatar' => 'avatar',
        );

        foreach ($campos as $chave => $meta_key) {
            if (isset($params[$chave])) {
                update_post_meta($id, $meta_key, sanitize_text_field($params[$chave]));
            }
        }

        // Senha so atualiza se foi enviada
        if (!empty($params['senha'])) {
            update_post_meta($id, 'senha', wp_hash_password($params['senha']));
        }

        $post_atualizado = get_post($id);
        return rest_ensure_response(array(
            'data' => $this->formatar_usuario($post_atualizado),
            'mensagem' => 'Usuario atualizado com sucesso',
        ));
    }

    /**
     * DELETE /wp-json/crud/v1/usuarios/<id>
     * Remove um usuario
     */
    public function deletar_usuario($request) {
        $id = $request['id'];
        $post = get_post($id);

        if (!$post || $post->post_type !== 'usuario') {
            return new WP_Error('nao_encontrado', 'Usuario nao encontrado', array('status' => 404));
        }

        wp_delete_post($id, true);

        return rest_ensure_response(array(
            'id' => $id,
            'mensagem' => 'Usuario removido com sucesso',
        ));
    }
}

new CRUD_Usuarios_Plugin();