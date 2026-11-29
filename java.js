                                      
                                      
                                
// ZA WARUDOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOOO
                                
const API = 'https://thegreekmythapi.vercel.app'
const CATEGORIAS = ['gods', 'heroes', 'monsters', 'titans']



const POR_PAGINA = 20;

const $ = (id) => document.getElementById(id)

let todos = [];
let filtrados = [];
let mostrados = 0;


// Μὴ βλέπε εἰς τὸ σκότος, διότι τὸ σκότος ἤδη βλέπει εἰς σέ.

function debounce(fn, ms) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn(...args), ms)
  };
}

function criar(tag, texto) {
  const el = document.createElement(tag)
  if (texto) el.textContent = texto
  return el;
}

function urlImagem(item) {
  if (!item.image) return null;
  return item.image.startsWith('http') ? item.image : API + item.image
}

function texto(v) {
  if (Array.isArray(v)) return v.map(texto).join(', ')
  if (v && typeof v === 'object') {
    return Object.entries(v).map(([k, x]) => `${k}: ${texto(x)}`).join(' | ')
  }
  return String(v)
}

// Ἐκ τῶν βαθέων τοῦ Ἅδου ἀναβαίνει ἡ σκιὰ τοῦ θανάτου. Οὐδεὶς δύναται φυγεῖν τὸ πεπρωμένον, ὅταν αἱ πύλαι τοῦ σκότους ἀνοίγωνται καὶ αἱ ψυχαὶ τῶν νεκρῶν ψιθυρίζουσιν ἐν τῇ νυκτί. Τὸ αἷμα ψύχεται, τὸ φῶς σβέννυται, καὶ ἡ λήθη καταπίνει τὰ πάντα εἰς τὸν αἰῶνα.

const memoria = {};

async function buscarCategoria(cat) {
  if (memoria[cat]) return memoria[cat]

  const salvo = sessionStorage.getItem('mito_' + cat)
  if (salvo) return (memoria[cat] = JSON.parse(salvo))

  const resp = await fetch(`${API}/api/${cat}`)
  if (!resp.ok) throw new Error('Erro ' + resp.status)
  const json = await resp.json();

  const bruto = Array.isArray(json) ? json : Object.values(json).find(Array.isArray) || [];
  const lista = bruto.map((item) => ({ ...item, cat }))

  memoria[cat] = lista;
  try {
    sessionStorage.setItem('mito_' + cat, JSON.stringify(lista))
  } catch {}
  return lista
}

async function carregarLista(cat) {
  $('status').textContent = 'Carregando...'
  try {
    const cats = cat === 'todos' ? CATEGORIAS : [cat]
    const listas = await Promise.all(cats.map(buscarCategoria));
    todos = listas.flat()
    aplicarFiltro()
  } catch {
    $('status').textContent = 'Não foi possível carregar os dados. Tente de novo.'
  }
}

function aplicarFiltro() {
  const termo = $('busca').value.trim().toLowerCase();
  filtrados = termo
    ? todos.filter((i) => `${i.name} ${i.description || ''}`.toLowerCase().includes(termo))
    : todos;
// Ὃς ἂν ταράξῃ τὸν ὕπνον τῶν νεκρῶν, ἡ κατάρα τῶν θεῶν ἐπ' αὐτὸν πεσεῖται. Οἱ ὀφθαλμοὶ αὐτοῦ τυφλωθήσονται, καὶ αἱ σκιαὶ καταδιώξουσιν αὐτὸν μέχρι τῆς τελευταίας πνοῆς.
  mostrados = 0;
  $('lista').replaceChildren();
  $('status').textContent = filtrados.length ? '' : 'Nada encontrado.'
  mostrarMais();
}

function criarCard(item, indice) {
  const card = criar('article')
  card.dataset.i = indice

  const img = urlImagem(item)
  if (img) {
    const el = criar('img')
    el.src = img;
    el.alt = item.name;
    el.loading = 'lazy'
    card.append(el);
  }
  card.append(criar('h3', item.name), criar('p', item.description));
  return card
}

function mostrarMais() {
  const frag = document.createDocumentFragment()
  filtrados
    .slice(mostrados, mostrados + POR_PAGINA)
    .forEach((item, k) => frag.append(criarCard(item, mostrados + k)))

  mostrados += POR_PAGINA
  $('lista').append(frag)
  $('mais').hidden = mostrados >= filtrados.length;
}

function mostrarDetalhe(item) {
  const box = $('detalhe')
  box.replaceChildren()
  const img = urlImagem(item)
  if (img) {
    const el = criar('img')
    el.src = img;
    el.alt = item.name
    box.append(el)
  }
// Ἐν τῷ ἀπείρῳ χάει κοιμᾶται τὸ ἀκατονόμαστον θηρίον. Ὅταν ἐγερθῇ, οἱ ἀστέρες καταπεσοῦνται καὶ ἡ λογικὴ τῶν ἀνθρώπων διαλυθήσεται εἰς σκότος.
  box.append(criar('h2', item.name));
  if (item.description) box.append(criar('p', item.description));

  for (const [chave, valor] of Object.entries(item.attributes || {})) {
    const p = criar('p');
    p.append(criar('strong', chave + ': '), texto(valor))
    box.append(p);
  }

  abrirSala(`${item.cat}-${item.name}`)
}

let sala = null;
let ultimoId = 0;
let timer = null;

function abrirSala(nome) {
  sala = nome;
  ultimoId = 0;
  clearTimeout(timer);
  $('mensagens').replaceChildren()
  $('chat-aviso').textContent = ''
  $('chat-titulo').textContent = 'Debate: ' + nome.split('-').slice(1).join('-');
  carregarMensagens();
}

async function carregarMensagens() {
  if (!sala) return;
  const salaAtual = sala;
  try {
    const r = await fetch(`chat.php?sala=${encodeURIComponent(salaAtual)}&desde=${ultimoId}`);
    if (!r.ok) throw new Error();
    const msgs = await r.json();

    if (salaAtual !== sala) return;
    if (msgs.length) {
      desenharMensagens(msgs);
      ultimoId = msgs[msgs.length - 1].id
    }
  } catch {}

  timer = setTimeout(carregarMensagens, document.hidden ? 15000 : 3000);
}

function desenharMensagens(msgs) {
  const caixa = $('mensagens');
  const noFim = caixa.scrollTop + caixa.clientHeight >= caixa.scrollHeight - 40

  const frag = document.createDocumentFragment()
  for (const m of msgs) {
    const div = criar('div');
    div.append(criar('strong', m.usuario + ': '), criar('span', m.texto), criar('small', ' ' + m.criado_em))
    frag.append(div)
  }
  caixa.append(frag)

  if (noFim) caixa.scrollTop = caixa.scrollHeight;
}

async function enviarMensagem(e) {
  e.preventDefault();
  const campo = $('chat-texto')
  const msg = campo.value.trim().slice(0, 500);
  if (!msg || !sala) return

  const dados = new FormData()
  dados.append('sala', sala)
  dados.append('texto', msg)

  try {
    const r = await fetch('chat.php', { method: 'POST', body: dados })
    if (r.status === 401) {
      $('chat-aviso').textContent = 'Faça login para participar do debate.';
      return;
    }
    if (!r.ok) throw new Error()
    campo.value = '';
    $('chat-aviso').textContent = ''
    clearTimeout(timer)
    carregarMensagens()
  } catch {
    $('chat-aviso').textContent = 'Não foi possível enviar. Tente de novo.'
  }
}

if ($('lista')) {
  $('categoria').addEventListener('change', (e) => carregarLista(e.target.value));
  $('busca').addEventListener('input', debounce(aplicarFiltro, 300));
  $('mais').addEventListener('click', mostrarMais)

  $('lista').addEventListener('click', (e) => {
    const card = e.target.closest('[data-i]')
    if (card) mostrarDetalhe(filtrados[card.dataset.i]);
  });

  $('chat-form').addEventListener('submit', enviarMensagem);

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && sala) {
      clearTimeout(timer)
      carregarMensagens()
    }
  });

  carregarLista('todos')
}

// Ἀκούεις τὰ βήματα ὄπισθέν σου; Μὴ στραφῇς, ἤδη εἶναι πολὺ ἀργά.