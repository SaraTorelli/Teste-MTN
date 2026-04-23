/**
 * Servico de comunicacao com a API WordPress
 * Todas as chamadas HTTP passam por aqui
 *
 * Em producao (Docker), as requisicoes vao para /api/ que o nginx
 * proxy para o WordPress: /api/usuarios -> /wp-json/crud/v1/usuarios
 *
 * A API tambem pode ser acessada diretamente em:
 *   http://localhost:8080/wp-json/crud/v1/usuarios
 */

const API_BASE = '/api'

async function requisicao(endpoint, opcoes = {}) {
  const url = `${API_BASE}${endpoint}`

  const config = {
    headers: { 'Content-Type': 'application/json' },
    ...opcoes,
  }

  if (config.body && typeof config.body === 'object') {
    config.body = JSON.stringify(config.body)
  }

  const resposta = await fetch(url, config)
  const dados = await resposta.json()

  if (!resposta.ok) {
    const mensagem = dados.message || dados.erro || 'Erro na requisicao'
    throw new Error(
      Array.isArray(mensagem) ? mensagem.join(' ') : mensagem
    )
  }

  return dados
}

export async function listarUsuarios() {
  return requisicao('/usuarios')
}

export async function criarUsuario(dados) {
  return requisicao('/usuarios', { method: 'POST', body: dados })
}

export async function atualizarUsuario(id, dados) {
  return requisicao(`/usuarios/${id}`, { method: 'PUT', body: dados })
}

export async function deletarUsuario(id) {
  return requisicao(`/usuarios/${id}`, { method: 'DELETE' })
}