/**
 * Painel do Usuário - Integração com Back-end
 * Sistema GYM
 */

// ============================================
// VARIÁVEIS GLOBAIS
// ============================================
let usuarioLogadoId = null;

// ============================================
// INICIALIZAÇÃO
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    carregarPerfil();
    carregarModalidades();
    configurarEventos();
    verificarModalidadeSelecionada();
    configurarDataMinima();
});

// ============================================
// PERFIL
// ============================================

async function carregarPerfil() {
    try {
        const response = await fetch('backend/api/perfil.php', {
            credentials: 'include'
        });

        if (response.status === 401) {
            // Não autenticado, redireciona para login
            window.location.href = 'login.html';
            return;
        }

        const data = await response.json();

        if (data.success) {
            const perfil = data.perfil;
            
            // Salva o ID do usuário logado
            usuarioLogadoId = perfil.id;
            
            document.getElementById('nomeUsuario').textContent = perfil.nome;
            document.getElementById('inputNome').value = perfil.nome;
            document.getElementById('inputEmail').value = perfil.email;

            // Se for admin, mostra todas as abas de administração
            if (perfil.tipo === 'admin') {
                document.getElementById('list-admin-usuarios-list').style.display = 'block';
                document.getElementById('list-admin-modalidades-list').style.display = 'block';
                document.getElementById('list-admin-horarios-list').style.display = 'block';
                document.getElementById('list-admin-historia-list').style.display = 'block';
                document.getElementById('list-admin-contatos-list').style.display = 'block';
            } else {
                // Esconde as abas de admin para usuários normais
                document.getElementById('list-admin-usuarios-list').style.display = 'none';
                document.getElementById('list-admin-modalidades-list').style.display = 'none';
                document.getElementById('list-admin-horarios-list').style.display = 'none';
                document.getElementById('list-admin-historia-list').style.display = 'none';
                document.getElementById('list-admin-contatos-list').style.display = 'none';
            }
        }
    } catch (error) {
        console.error('Erro ao carregar perfil:', error);
    }
}

// Atualizar perfil
document.getElementById('formPerfil').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const mensagemDiv = document.getElementById('mensagemPerfil');
    const btn = this.querySelector('button[type="submit"]');

    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        const response = await fetch('backend/api/perfil.php', {
            method: 'POST',
            body: formData,
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            // Atualiza o nome no topo
            const nomeNovo = formData.get('nome_perfil');
            document.getElementById('nomeUsuario').textContent = nomeNovo;

            // Limpa a senha
            document.getElementById('inputSenha').value = '';

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            mensagemDiv.className = 'alert alert-danger';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');
        }
    } catch (error) {
        mensagemDiv.className = 'alert alert-danger';
        mensagemDiv.textContent = 'Erro ao atualizar perfil';
        mensagemDiv.classList.remove('d-none');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Salvar Alterações';
    }
});

// Excluir conta
document.getElementById('btnExcluirConta').addEventListener('click', async function() {
    if (!confirm('Tem certeza que deseja excluir sua conta? Esta ação não pode ser desfeita!')) {
        return;
    }

    try {
        const response = await fetch('backend/api/perfil.php', {
            method: 'DELETE',
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            window.location.href = 'index.html';
        } else {
            alert('Erro ao excluir conta: ' + data.message);
        }
    } catch (error) {
        alert('Erro ao excluir conta');
    }
});

// ============================================
// AGENDAMENTOS
// ============================================

// Carregar modalidades para o select
async function carregarModalidades() {
    try {
        const response = await fetch('backend/api/modalidades.php', {
            credentials: 'include'
        });
        const data = await response.json();

        if (data.success) {
            const select = document.getElementById('selectModalidade');
            select.innerHTML = '<option value="">Selecione uma modalidade</option>';

            data.modalidades.forEach(modalidade => {
                const option = document.createElement('option');
                option.value = modalidade.id;
                option.textContent = modalidade.nome;
                select.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Erro ao carregar modalidades:', error);
    }
}

// Carregar agendamentos quando clicar na aba
document.getElementById('list-treinos-list').addEventListener('click', function() {
    carregarAgendamentos();
});

async function carregarAgendamentos() {
    const container = document.getElementById('listaAgendamentos');
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div></div>';

    try {
        const response = await fetch('backend/api/agendamentos.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            if (data.agendamentos.length === 0) {
                container.innerHTML = '<p class="text-center text-muted">Você ainda não tem agendamentos.</p>';
                return;
            }

            let html = '<table class="table table-striped"><thead><tr><th>Modalidade</th><th>Data</th><th>Dia</th><th>Horário</th><th>Instrutor</th><th>Status</th><th>Ações</th></tr></thead><tbody>';

            data.agendamentos.forEach(agendamento => {
                const dataFormatada = new Date(agendamento.data_agendamento + 'T00:00:00').toLocaleDateString('pt-BR');
                const statusBadge = agendamento.status === 'confirmado' ? 'success' : 'secondary';
                
                // Usa horario_id se existir, senão usa o horario antigo
                const horarioTexto = agendamento.horario_hora 
                    ? agendamento.horario_hora.substring(0, 5) 
                    : (agendamento.horario || '-');
                const diaTexto = agendamento.horario_dia_semana || '-';
                const instrutorTexto = agendamento.instrutor || '-';

                html += `
                    <tr>
                        <td>${agendamento.modalidade_nome}</td>
                        <td>${dataFormatada}</td>
                        <td>${diaTexto}</td>
                        <td>${horarioTexto}</td>
                        <td>${instrutorTexto}</td>
                        <td><span class="badge bg-${statusBadge}">${agendamento.status}</span></td>
                        <td>
                            <button class="btn btn-danger btn-sm" onclick="cancelarAgendamento(${agendamento.id})">Cancelar</button>
                        </td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        }
    } catch (error) {
        container.innerHTML = '<p class="text-center text-danger">Erro ao carregar agendamentos</p>';
    }
}

// Criar novo agendamento
document.getElementById('formNovoAgendamento').addEventListener('submit', async function(e) {
    e.preventDefault();

    const horarioId = document.getElementById('inputHorarioId').value;
    
    if (!horarioId) {
        alert('Por favor, selecione um horário.');
        return;
    }

    const formData = new FormData(this);
    const btn = document.getElementById('btnConfirmarAgendamento');

    btn.disabled = true;
    btn.textContent = 'Agendando...';

    try {
        const response = await fetch('backend/api/agendamentos.php', {
            method: 'POST',
            body: formData,
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            const mensagemDiv = document.getElementById('mensagemAgendamentos');
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            // Fecha o modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalNovoAgendamento'));
            modal.hide();

            // Limpa o formulário
            this.reset();
            document.getElementById('horariosDisponiveisContainer').style.display = 'none';
            document.getElementById('mensagemSemHorarios').style.display = 'none';

            // Recarrega a lista
            carregarAgendamentos();

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            alert(data.message || 'Erro ao criar agendamento');
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao criar agendamento');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Confirmar Agendamento';
    }
});

// Quando mudar modalidade ou data, carregar horários disponíveis
document.getElementById('selectModalidade').addEventListener('change', carregarHorariosDisponiveisAgendamento);
document.getElementById('inputDataAgendamento').addEventListener('change', carregarHorariosDisponiveisAgendamento);

async function carregarHorariosDisponiveisAgendamento() {
    const modalidadeId = document.getElementById('selectModalidade').value;
    const data = document.getElementById('inputDataAgendamento').value;
    
    const container = document.getElementById('listaHorariosDisponiveis');
    const containerDiv = document.getElementById('horariosDisponiveisContainer');
    const mensagemSem = document.getElementById('mensagemSemHorarios');
    
    // Limpa seleção anterior
    document.getElementById('inputHorarioId').value = '';
    
    if (!modalidadeId || !data) {
        containerDiv.style.display = 'none';
        mensagemSem.style.display = 'none';
        return;
    }

    // Mostra loading
    container.innerHTML = '<div class="text-center py-3"><div class="spinner-border spinner-border-sm"></div> Carregando horários...</div>';
    containerDiv.style.display = 'block';
    mensagemSem.style.display = 'none';

    try {
        const response = await fetch(`backend/api/horarios-disponiveis.php?modalidade_id=${modalidadeId}&data=${data}`, {
            credentials: 'include'
        });

        const result = await response.json();

        if (result.success && result.horarios.length > 0) {
            let html = '';
            
            result.horarios.forEach(horario => {
                const disabled = horario.lotado ? 'disabled' : '';
                const badgeClass = horario.lotado ? 'bg-danger' : (horario.vagas_restantes <= 3 ? 'bg-warning' : 'bg-success');
                const textoVagas = horario.lotado ? 'LOTADO' : `${horario.vagas_restantes} vaga(s)`;
                
                html += `
                    <div class="list-group-item list-group-item-action ${disabled}" 
                         style="cursor: ${horario.lotado ? 'not-allowed' : 'pointer'};"
                         onclick="${horario.lotado ? '' : `selecionarHorario(${horario.id}, this)`}">
                        <div class="d-flex w-100 justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1">
                                    <i class="fas fa-clock"></i> ${horario.horario.substring(0, 5)}
                                    ${horario.dia_semana ? `<small class="text-muted">- ${horario.dia_semana}</small>` : ''}
                                </h6>
                                ${horario.instrutor ? `<small class="text-muted"><i class="fas fa-user"></i> ${horario.instrutor}</small>` : ''}
                            </div>
                            <span class="badge ${badgeClass}">${textoVagas}</span>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        } else {
            containerDiv.style.display = 'none';
            mensagemSem.style.display = 'block';
        }
    } catch (error) {
        console.error('Erro ao carregar horários:', error);
        container.innerHTML = '<div class="alert alert-danger">Erro ao carregar horários</div>';
    }
}

function selecionarHorario(horarioId, elemento) {
    // Remove seleção anterior
    document.querySelectorAll('#listaHorariosDisponiveis .list-group-item').forEach(item => {
        item.classList.remove('active');
    });
    
    // Marca como selecionado
    elemento.classList.add('active');
    
    // Define o valor no campo hidden
    document.getElementById('inputHorarioId').value = horarioId;
}

// Criar novo agendamento (código antigo removido)

// Cancelar agendamento
async function cancelarAgendamento(id) {
    if (!confirm('Deseja realmente cancelar este agendamento?')) {
        return;
    }

    try {
        const response = await fetch('backend/api/agendamentos.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `agendamento_id=${id}`,
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            const mensagemDiv = document.getElementById('mensagemAgendamentos');
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            carregarAgendamentos();

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Erro ao cancelar agendamento');
    }
}

// ============================================
// ÁREA ADMINISTRATIVA
// ============================================

async function carregarUsuariosAdmin() {
    const container = document.getElementById('listaUsuariosAdmin');

    try {
        const response = await fetch('backend/api/admin-usuarios.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            if (data.usuarios.length === 0) {
                container.innerHTML = '<p class="text-center text-muted">Nenhum usuário encontrado.</p>';
                return;
            }

            let html = '<ul class="list-group">';

            data.usuarios.forEach(usuario => {
                const tipoBadge = usuario.tipo === 'admin' ? 'danger' : usuario.tipo === 'instrutor' ? 'warning' : 'primary';
                const isUsuarioLogado = usuario.id == usuarioLogadoId;
                const nomeDisplay = isUsuarioLogado ? usuario.nome + ' <span class="text-primary">(Você)</span>' : usuario.nome;
                
                // Botão de excluir - desabilitado para o próprio usuário
                const botaoExcluir = isUsuarioLogado 
                    ? '<button class="btn btn-sm btn-secondary" disabled title="Você não pode excluir sua própria conta">Excluir</button>'
                    : `<button class="btn btn-sm btn-danger" onclick="excluirUsuario(${usuario.id}, '${usuario.nome}')">Excluir</button>`;

                html += `
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong>${nomeDisplay}</strong>
                            <span class="badge bg-${tipoBadge} ms-2">${usuario.tipo}</span>
                            <br>
                            <small class="text-muted">${usuario.email} | ${usuario.total_agendamentos} agendamento(s)</small>
                        </div>
                        ${botaoExcluir}
                    </li>
                `;
            });

            html += '</ul>';
            container.innerHTML = html;
        }
    } catch (error) {
        container.innerHTML = '<p class="text-center text-danger">Erro ao carregar usuários</p>';
    }
}

// Carregar quando clicar na aba admin de usuários
document.getElementById('list-admin-usuarios-list').addEventListener('click', function() {
    carregarUsuariosAdmin();
});

// Excluir usuário (admin)
async function excluirUsuario(id, nome) {
    if (!confirm(`Deseja realmente excluir o usuário "${nome}"?`)) {
        return;
    }

    try {
        const response = await fetch('backend/api/admin-usuarios.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `usuario_id=${id}`,
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            carregarUsuariosAdmin();
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Erro ao excluir usuário');
    }
}

// ============================================
// ÁREA ADMINISTRATIVA - MODALIDADES
// ============================================

async function carregarModalidadesAdmin() {
    const container = document.getElementById('listaModalidadesAdmin');
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div></div>';

    try {
        const response = await fetch('backend/api/admin-modalidades.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            if (data.modalidades.length === 0) {
                container.innerHTML = '<p class="text-center text-muted">Nenhuma modalidade cadastrada.</p>';
                return;
            }

            let html = '<table class="table table-striped"><thead><tr><th>Nome</th><th>Duração</th><th>Capacidade</th><th>Status</th><th>Ações</th></tr></thead><tbody>';

            data.modalidades.forEach(modalidade => {
                const statusBadge = modalidade.ativo ? 'success' : 'secondary';
                const statusTexto = modalidade.ativo ? 'Ativa' : 'Inativa';

                html += `
                    <tr>
                        <td><strong>${modalidade.nome}</strong><br><small class="text-muted">${modalidade.descricao}</small></td>
                        <td>${modalidade.duracao_minutos} min</td>
                        <td>${modalidade.capacidade_maxima} pessoas</td>
                        <td><span class="badge bg-${statusBadge}">${statusTexto}</span></td>
                        <td>
                            <button class="btn btn-sm btn-primary me-1" onclick="editarModalidade(${modalidade.id})">Editar</button>
                            <button class="btn btn-sm btn-danger" onclick="excluirModalidade(${modalidade.id}, '${modalidade.nome}')">Excluir</button>
                        </td>
                    </tr>
                `;
            });

            html += '</tbody></table>';
            container.innerHTML = html;
        }
    } catch (error) {
        container.innerHTML = '<p class="text-center text-danger">Erro ao carregar modalidades</p>';
    }
}

// Carregar quando clicar na aba de modalidades
document.getElementById('list-admin-modalidades-list').addEventListener('click', function() {
    carregarModalidadesAdmin();
});

// Resetar formulário ao clicar em "Nova Modalidade"
document.getElementById('btnNovaModalidade').addEventListener('click', function() {
    document.getElementById('tituloModalModalidade').textContent = 'Nova Modalidade';
    document.getElementById('formNovaModalidade').reset();
    document.getElementById('inputModalidadeId').value = '';
    document.getElementById('inputModalidadeAtivo').checked = true;
});

// Criar/Atualizar modalidade
document.getElementById('formNovaModalidade').addEventListener('submit', async function(e) {
    e.preventDefault();

    const modalidadeId = document.getElementById('inputModalidadeId').value;
    const isEdicao = modalidadeId !== '';

    const btn = this.querySelector('button[type="submit"]');
    const textoOriginal = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        // Cria os dados do formulário manualmente para incluir o checkbox
        const formData = new FormData(this);
        
        // Força o envio do campo 'ativo' mesmo quando desmarcado
        if (!formData.has('ativo')) {
            formData.set('ativo', '0');
        } else {
            formData.set('ativo', '1');
        }
        
        // Para PUT request, precisa converter para URLSearchParams
        const bodyData = isEdicao ? new URLSearchParams(formData).toString() : formData;
        
        const response = await fetch('backend/api/admin-modalidades.php', {
            method: isEdicao ? 'PUT' : 'POST',
            body: bodyData,
            credentials: 'include',
            headers: isEdicao ? {
                'Content-Type': 'application/x-www-form-urlencoded'
            } : {}
        });

        const data = await response.json();

        if (data.success) {
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalNovaModalidade'));
            modal.hide();
            this.reset();
            document.getElementById('inputModalidadeId').value = '';

            const mensagemDiv = document.getElementById('mensagemModalidades');
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            carregarModalidadesAdmin();

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            alert(data.message);
        }
    } catch (error) {
        console.error('Erro ao salvar modalidade:', error);
        alert('Erro ao salvar modalidade');
    } finally {
        btn.disabled = false;
        btn.textContent = textoOriginal;
    }
});

// Editar modalidade
async function editarModalidade(id) {
    try {
        const response = await fetch('backend/api/admin-modalidades.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            const modalidade = data.modalidades.find(m => m.id === id);
            if (modalidade) {
                document.getElementById('tituloModalModalidade').textContent = 'Editar Modalidade';
                document.getElementById('inputModalidadeId').value = modalidade.id;
                document.getElementById('inputModalidadeNome').value = modalidade.nome;
                document.getElementById('inputModalidadeDescricao').value = modalidade.descricao;
                document.getElementById('inputModalidadeDuracao').value = modalidade.duracao_minutos;
                document.getElementById('inputModalidadeCapacidade').value = modalidade.capacidade_maxima;
                document.getElementById('inputModalidadeImagem').value = modalidade.imagem_url || 'img/musculacao.jpg';
                document.getElementById('inputModalidadeAtivo').checked = modalidade.ativo == 1;

                const modal = new bootstrap.Modal(document.getElementById('modalNovaModalidade'));
                modal.show();
            }
        }
    } catch (error) {
        alert('Erro ao carregar dados da modalidade');
    }
}

// Excluir modalidade
async function excluirModalidade(id, nome) {
    if (!confirm(`Deseja realmente excluir a modalidade "${nome}"?`)) {
        return;
    }

    try {
        const response = await fetch('backend/api/admin-modalidades.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `modalidade_id=${id}`,
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            const mensagemDiv = document.getElementById('mensagemModalidades');
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            carregarModalidadesAdmin();

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Erro ao excluir modalidade');
    }
}

// Limpar formulário ao abrir modal para nova modalidade
document.getElementById('modalNovaModalidade').addEventListener('hidden.bs.modal', function() {
    document.getElementById('formNovaModalidade').reset();
    document.getElementById('inputModalidadeId').value = '';
    document.getElementById('tituloModalModalidade').textContent = 'Nova Modalidade';
});

// ============================================
// ÁREA ADMINISTRATIVA - HISTÓRIA
// ============================================

async function carregarHistoria() {
    try {
        const response = await fetch('backend/api/admin-historia.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            document.getElementById('textareaHistoria').value = data.historia;
        }
    } catch (error) {
        console.error('Erro ao carregar história:', error);
    }
}

// Carregar quando clicar na aba de história
document.getElementById('list-admin-historia-list').addEventListener('click', function() {
    carregarHistoria();
});

// Salvar história
document.getElementById('formHistoria').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const btn = this.querySelector('button[type="submit"]');

    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        const response = await fetch('backend/api/admin-historia.php', {
            method: 'POST',
            body: formData,
            credentials: 'include'
        });

        const data = await response.json();

        const mensagemDiv = document.getElementById('mensagemHistoria');

        if (data.success) {
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            setTimeout(() => {
                mensagemDiv.classList.add('d-none');
            }, 3000);
        } else {
            mensagemDiv.className = 'alert alert-danger';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');
        }
    } catch (error) {
        const mensagemDiv = document.getElementById('mensagemHistoria');
        mensagemDiv.className = 'alert alert-danger';
        mensagemDiv.textContent = 'Erro ao salvar história';
        mensagemDiv.classList.remove('d-none');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Salvar História';
    }
});

// ============================================
// ÁREA ADMINISTRATIVA - MENSAGENS DE CONTATO
// ============================================

async function carregarContatosAdmin() {
    const container = document.getElementById('listaContatosAdmin');
    container.innerHTML = '<div class="text-center py-5"><div class="spinner-border"></div></div>';

    try {
        const response = await fetch('backend/api/admin-contatos.php', {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            if (data.mensagens.length === 0) {
                container.innerHTML = '<p class="text-center text-muted">Nenhuma mensagem recebida.</p>';
                return;
            }

            let html = '';

            data.mensagens.forEach((msg, index) => {
                const dataFormatada = new Date(msg.data_envio).toLocaleString('pt-BR');
                
                html += `
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${msg.nome}</strong>
                                <span class="badge bg-info ms-2">${msg.tipo_usuario}</span>
                                <span class="badge bg-secondary ms-1">${msg.tipo_contato}</span>
                            </div>
                            <small class="text-muted">${dataFormatada}</small>
                        </div>
                        <div class="card-body">
                            <p class="mb-2"><strong>E-mail:</strong> ${msg.email}</p>
                            ${msg.telefone ? `<p class="mb-2"><strong>Telefone:</strong> ${msg.telefone}</p>` : ''}
                            <p class="mb-0"><strong>Mensagem:</strong></p>
                            <p class="text-muted">${msg.mensagem}</p>
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        }
    } catch (error) {
        container.innerHTML = '<p class="text-center text-danger">Erro ao carregar mensagens</p>';
    }
}

// Carregar quando clicar na aba de mensagens
document.getElementById('list-admin-contatos-list').addEventListener('click', function() {
    carregarContatosAdmin();
});

// ============================================
// ADMIN - HORÁRIOS DAS MODALIDADES
// ============================================

async function carregarHorariosAdmin(modalidadeId = null) {
    const container = document.getElementById('listaHorariosAdmin');
    
    try {
        let url = 'backend/api/admin-horarios.php';
        if (modalidadeId) {
            url += `?modalidade_id=${modalidadeId}`;
        }
        
        const response = await fetch(url, {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            if (data.horarios.length === 0) {
                container.innerHTML = `
                    <div class="alert alert-info">
                        Nenhum horário cadastrado.
                    </div>
                `;
                return;
            }

            let html = `
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Modalidade</th>
                                <th>Dia</th>
                                <th>Horário</th>
                                <th>Vagas</th>
                                <th>Agendados</th>
                                <th>Instrutor</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            data.horarios.forEach(horario => {
                const vagasRestantes = horario.vagas_disponiveis - horario.total_agendamentos;
                const corStatus = horario.ativo ? 'success' : 'secondary';
                const textoStatus = horario.ativo ? 'Ativo' : 'Inativo';
                
                html += `
                    <tr>
                        <td>${horario.modalidade_nome || 'N/A'}</td>
                        <td>${horario.dia_semana}</td>
                        <td>${horario.horario.substring(0, 5)}</td>
                        <td>${horario.vagas_disponiveis}</td>
                        <td>
                            <span class="badge ${vagasRestantes === 0 ? 'bg-danger' : 'bg-info'}">
                                ${horario.total_agendamentos}
                            </span>
                        </td>
                        <td>${horario.instrutor || '-'}</td>
                        <td><span class="badge bg-${corStatus}">${textoStatus}</span></td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="editarHorario(${horario.id})">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="excluirHorario(${horario.id}, ${horario.total_agendamentos})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            container.innerHTML = html;
        } else {
            container.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
    } catch (error) {
        console.error('Erro ao carregar horários:', error);
        container.innerHTML = `<div class="alert alert-danger">Erro ao carregar horários.</div>`;
    }
}

async function editarHorario(id) {
    try {
        const response = await fetch(`backend/api/admin-horarios.php?id=${id}`, {
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success && data.horarios.length > 0) {
            const horario = data.horarios[0];
            
            // Preenche o formulário
            document.getElementById('inputHorarioId').value = horario.id;
            document.getElementById('inputHorarioModalidade').value = horario.modalidade_id;
            document.getElementById('inputHorarioDia').value = horario.dia_semana;
            document.getElementById('inputHorarioHora').value = horario.horario;
            document.getElementById('inputHorarioVagas').value = horario.vagas_disponiveis;
            document.getElementById('inputHorarioInstrutor').value = horario.instrutor || '';
            document.getElementById('inputHorarioAtivo').checked = horario.ativo == 1;
            
            // Mostra aviso se houver agendamentos
            if (horario.total_agendamentos > 0) {
                document.getElementById('avisoVagas').innerHTML = `
                    <span class="text-warning">
                        ⚠️ Existem ${horario.total_agendamentos} agendamento(s) neste horário. 
                        Não reduza as vagas abaixo deste número.
                    </span>
                `;
            } else {
                document.getElementById('avisoVagas').innerHTML = '';
            }
            
            // Altera o título do modal
            document.getElementById('tituloModalHorario').textContent = 'Editar Horário';
            document.getElementById('btnSalvarHorario').textContent = 'Atualizar';
            
            // Mostra o modal
            const modal = new bootstrap.Modal(document.getElementById('modalNovoHorario'));
            modal.show();
        }
    } catch (error) {
        console.error('Erro ao editar horário:', error);
        alert('Erro ao carregar horário para edição.');
    }
}

async function excluirHorario(id, totalAgendamentos) {
    if (totalAgendamentos > 0) {
        alert(`Não é possível excluir este horário pois existem ${totalAgendamentos} agendamento(s) ativos. Desative o horário ao invés de excluí-lo.`);
        return;
    }
    
    if (!confirm('Tem certeza que deseja excluir este horário?')) {
        return;
    }

    try {
        const response = await fetch('backend/api/admin-horarios.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: id }),
            credentials: 'include'
        });

        const data = await response.json();

        const mensagemDiv = document.getElementById('mensagemHorarios');
        
        if (data.success) {
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');
            
            carregarHorariosAdmin();
        } else {
            mensagemDiv.className = 'alert alert-danger';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');
        }

        setTimeout(() => mensagemDiv.classList.add('d-none'), 5000);
    } catch (error) {
        console.error('Erro ao excluir horário:', error);
        alert('Erro ao excluir horário.');
    }
}

// Form de criar/editar horário
document.getElementById('formNovoHorario').addEventListener('submit', async function(e) {
    e.preventDefault();

    const horarioId = document.getElementById('inputHorarioId').value;
    const formData = {
        modalidade_id: document.getElementById('inputHorarioModalidade').value,
        dia_semana: document.getElementById('inputHorarioDia').value,
        horario: document.getElementById('inputHorarioHora').value,
        vagas_disponiveis: document.getElementById('inputHorarioVagas').value,
        instrutor: document.getElementById('inputHorarioInstrutor').value,
        ativo: document.getElementById('inputHorarioAtivo').checked ? '1' : '0'
    };

    // Se está editando, inclui o ID
    if (horarioId) {
        formData.id = horarioId;
    }

    const mensagemDiv = document.getElementById('mensagemHorarios');
    const btn = document.getElementById('btnSalvarHorario');

    btn.disabled = true;
    btn.textContent = 'Salvando...';

    try {
        const method = horarioId ? 'PUT' : 'POST';
        
        const response = await fetch('backend/api/admin-horarios.php', {
            method: method,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData),
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            mensagemDiv.className = 'alert alert-success';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');

            // Fecha o modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalNovoHorario'));
            modal.hide();

            // Recarrega a lista
            carregarHorariosAdmin();

            // Reseta o formulário
            this.reset();
            document.getElementById('inputHorarioId').value = '';
            document.getElementById('avisoVagas').innerHTML = '';
        } else {
            mensagemDiv.className = 'alert alert-danger';
            mensagemDiv.textContent = data.message;
            mensagemDiv.classList.remove('d-none');
        }

        setTimeout(() => mensagemDiv.classList.add('d-none'), 5000);
    } catch (error) {
        console.error('Erro ao salvar horário:', error);
        mensagemDiv.className = 'alert alert-danger';
        mensagemDiv.textContent = 'Erro ao salvar horário.';
        mensagemDiv.classList.remove('d-none');
    } finally {
        btn.disabled = false;
        btn.textContent = horarioId ? 'Atualizar' : 'Salvar';
    }
});

// Quando abrir a aba de horários, carregar
document.getElementById('list-admin-horarios-list').addEventListener('click', function() {
    carregarHorariosAdmin();
    carregarModalidadesParaFiltro();
});

// Botão para novo horário (reset do formulário)
document.getElementById('btnNovoHorario').addEventListener('click', function() {
    document.getElementById('formNovoHorario').reset();
    document.getElementById('inputHorarioId').value = '';
    document.getElementById('avisoVagas').innerHTML = '';
    document.getElementById('tituloModalHorario').textContent = 'Novo Horário';
    document.getElementById('btnSalvarHorario').textContent = 'Salvar';
});

// Filtro por modalidade
document.getElementById('filtroModalidadeHorarios').addEventListener('change', function() {
    const modalidadeId = this.value;
    carregarHorariosAdmin(modalidadeId || null);
});

async function carregarModalidadesParaFiltro() {
    try {
        // Carrega para o filtro
        const response1 = await fetch('backend/api/admin-modalidades.php', {
            credentials: 'include'
        });
        const data1 = await response1.json();
        
        if (data1.success) {
            const selectFiltro = document.getElementById('filtroModalidadeHorarios');
            const selectForm = document.getElementById('inputHorarioModalidade');
            
            // Limpa e preenche o filtro
            selectFiltro.innerHTML = '<option value="">Todas as Modalidades</option>';
            selectForm.innerHTML = '<option value="">Selecione uma modalidade</option>';
            
            data1.modalidades.forEach(mod => {
                const optionFiltro = document.createElement('option');
                optionFiltro.value = mod.id;
                optionFiltro.textContent = mod.nome;
                selectFiltro.appendChild(optionFiltro);
                
                const optionForm = document.createElement('option');
                optionForm.value = mod.id;
                optionForm.textContent = mod.nome;
                selectForm.appendChild(optionForm);
            });
        }
    } catch (error) {
        console.error('Erro ao carregar modalidades para filtro:', error);
    }
}

// ============================================
// REDIRECIONAMENTO DE MODALIDADES
// ============================================

function verificarModalidadeSelecionada() {
    const modalidadeSalva = localStorage.getItem('modalidadeSelecionada');
    
    if (modalidadeSalva) {
        try {
            const modalidade = JSON.parse(modalidadeSalva);
            
            // Remove do localStorage
            localStorage.removeItem('modalidadeSelecionada');
            
            // Aguarda 500ms para carregar as modalidades
            setTimeout(() => {
                // Ativa a aba de treinos
                const tabTreinos = document.getElementById('list-treinos-list');
                if (tabTreinos) {
                    tabTreinos.click();
                }
                
                // Mostra alerta informativo
                const container = document.getElementById('treinosContainer');
                if (container) {
                    const alerta = document.createElement('div');
                    alerta.className = 'alert alert-info alert-dismissible fade show mb-3';
                    alerta.innerHTML = `
                        <strong>Agendar ${modalidade.nome}</strong><br>
                        Selecione a modalidade, data e horário abaixo para agendar sua aula.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    container.insertBefore(alerta, container.firstChild);
                    
                    // Auto-seleciona a modalidade se possível
                    const selectModalidade = document.getElementById('modalidadeTreino');
                    if (selectModalidade) {
                        for (let option of selectModalidade.options) {
                            if (option.textContent.toLowerCase().includes(modalidade.nome.toLowerCase())) {
                                selectModalidade.value = option.value;
                                break;
                            }
                        }
                    }
                }
            }, 500);
        } catch (error) {
            console.error('Erro ao processar modalidade selecionada:', error);
        }
    }
}

// ============================================
// EVENTOS GERAIS
// ============================================

function configurarEventos() {
    // Botão de logout
    document.getElementById('btnSair').addEventListener('click', async function() {
        try {
            const response = await fetch('backend/api/logout.php', {
                credentials: 'include'
            });

            const data = await response.json();

            if (data.success) {
                window.location.href = 'index.html';
            }
        } catch (error) {
            window.location.href = 'index.html';
        }
    });
}

function configurarDataMinima() {
    // Define data mínima como hoje
    const hoje = new Date().toISOString().split('T')[0];
    const inputData = document.getElementById('inputDataAgendamento');
    if (inputData) {
        inputData.setAttribute('min', hoje);
    }
    
    // Reseta formulário quando modal de agendamento é aberto
    const modalAgendamento = document.getElementById('modalNovoAgendamento');
    if (modalAgendamento) {
        modalAgendamento.addEventListener('show.bs.modal', function() {
            document.getElementById('formNovoAgendamento').reset();
            document.getElementById('horariosDisponiveisContainer').style.display = 'none';
            document.getElementById('mensagemSemHorarios').style.display = 'none';
            document.getElementById('inputHorarioId').value = '';
        });
    }
}
