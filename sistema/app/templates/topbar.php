<?php
// app/templates/topbar.php — barra superior (desktop), mesma cor do menu lateral.
$tbUser = $_SESSION['user'] ?? [];
$tbNome = trim((string) ($tbUser['nome'] ?? 'Usuário'));
$tbPerfil = (string) ($tbUser['perfil'] ?? '');
$tbPartes = preg_split('/\s+/', $tbNome) ?: ['U'];
$tbPrimeiroNome = $tbPartes[0] ?? 'Usuário';
$tbIniciais = mb_strtoupper(mb_substr($tbPartes[0] ?? 'U', 0, 1) . (count($tbPartes) > 1 ? mb_substr(end($tbPartes), 0, 1) : ''));
$tbBase = BASE_URL;
$tbSuporte = $linkAcessoiControle ?? null;
$tbIsAdmin = function_exists('current_user_is_at_least_admin') && current_user_is_at_least_admin();
$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<header id="topbar" class="topbar d-none d-lg-flex">
  <div class="topbar-search">
    <select id="topbarModuleSelect" aria-label="Ir para módulo">
      <option value="">Ir para módulo...</option>
    </select>
  </div>

  <nav class="topbar-shortcuts">
    <a href="<?php echo $tbBase; ?>index.php" title="Visão geral"><i class="bi bi-speedometer2"></i><span>Visão geral</span></a>
    <?php if ($tbIsAdmin): ?>
      <a href="<?php echo $tbBase; ?>index.php?m=alunos&a=list" title="Alunos"><i class="bi bi-people"></i><span>Alunos</span></a>
      <a href="<?php echo $tbBase; ?>index.php?m=turmas&a=list" title="Turmas"><i class="bi bi-collection"></i><span>Turmas</span></a>
      <a href="<?php echo $tbBase; ?>index.php?m=financeiro&a=dashboard" title="Financeiro"><i class="bi bi-wallet2"></i><span>Financeiro</span></a>
    <?php else: ?>
      <a href="<?php echo $tbBase; ?>index.php?m=aulas&a=list" title="Aulas"><i class="bi bi-play-btn"></i><span>Aulas</span></a>
    <?php endif; ?>
  </nav>

  <div class="topbar-right">
    <a class="topbar-icon" href="<?php echo $tbBase; ?>index.php?m=manual&a=list" title="Manual"><i class="bi bi-book"></i></a>
    <?php if ($tbSuporte): ?>
      <a class="topbar-icon" href="<?php echo $e($tbSuporte); ?>" target="_blank" rel="noopener" title="Suporte"><i class="bi bi-headset"></i></a>
    <?php endif; ?>

    <div class="dropdown">
      <button class="topbar-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="topbar-avatar"><?php echo $e($tbIniciais); ?></span>
        <span class="topbar-user-name"><?php echo $e($tbPrimeiroNome); ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow topbar-dropdown">
        <li class="px-3 py-2">
          <div class="fw-semibold"><?php echo $e($tbNome); ?></div>
          <?php if ($tbPerfil !== ''): ?><span class="badge bg-secondary mt-1"><?php echo $e($tbPerfil); ?></span><?php endif; ?>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="<?php echo $tbBase; ?>index.php?m=auth&a=alterar_senha"><i class="bi bi-key me-2"></i>Alterar senha</a></li>
        <li><a class="dropdown-item" href="<?php echo $tbBase; ?>index.php?m=manual&a=list"><i class="bi bi-book me-2"></i>Manual</a></li>
        <?php if ($tbSuporte): ?>
          <li><a class="dropdown-item" href="<?php echo $e($tbSuporte); ?>" target="_blank" rel="noopener"><i class="bi bi-headset me-2"></i>Suporte</a></li>
        <?php endif; ?>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?php echo $tbBase; ?>login.php?logout=1"><i class="bi bi-box-arrow-right me-2"></i>Sair</a></li>
      </ul>
    </div>
  </div>
</header>

<style>
  .topbar {
    position: sticky; top: 0; z-index: 999;
    align-items: center; gap: 1.25rem;
    min-height: 64px; padding: .6rem 1.5rem;
    background-color: #0d0c31; color: #fff;
    border-bottom: 1px solid rgba(255, 255, 255, .08);
    box-shadow: 0 2px 8px rgba(0, 0, 0, .12);
  }
  .topbar-search { width: 280px; flex-shrink: 0; }
  .topbar-search .select2-container .select2-selection--single {
    height: 42px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, .15);
    background: rgba(255, 255, 255, .08); display: flex; align-items: center;
  }
  .topbar-search .select2-container .select2-selection__rendered { color: #fff !important; padding-left: 14px !important; }
  .topbar-search .select2-container .select2-selection__placeholder { color: rgba(255, 255, 255, .6) !important; }
  .topbar-search .select2-container .select2-selection__arrow { height: 40px !important; }
  .topbar-search .select2-container .select2-selection__arrow b { border-color: rgba(255, 255, 255, .7) transparent transparent transparent !important; }
  .topbar-shortcuts { display: flex; gap: .25rem; flex-grow: 1; }
  .topbar-shortcuts a, .topbar-icon {
    color: rgba(255, 255, 255, .8); text-decoration: none; border-radius: 10px;
    padding: .45rem .75rem; display: inline-flex; align-items: center; gap: .4rem; font-size: .92rem;
    transition: background .15s, color .15s;
  }
  .topbar-shortcuts a:hover, .topbar-icon:hover { background: rgba(255, 255, 255, .1); color: #fff; }
  .topbar-icon { font-size: 1.15rem; padding: .45rem .6rem; }
  .topbar-right { display: flex; align-items: center; gap: .35rem; margin-left: auto; }
  .topbar-user {
    display: inline-flex; align-items: center; gap: .55rem; background: transparent; border: 0;
    color: #fff; font-weight: 600; padding: .3rem .5rem; border-radius: 12px;
  }
  .topbar-user:hover { background: rgba(255, 255, 255, .1); }
  .topbar-user::after { color: rgba(255, 255, 255, .7); }
  .topbar-avatar {
    width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; font-size: .85rem; font-weight: 700;
    border: 2px solid rgba(255, 255, 255, .25);
  }
  .topbar-dropdown { min-width: 230px; border-radius: 12px; }
  @media (max-width: 1199.98px) { .topbar-shortcuts a span { display: none; } }
</style>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('topbarModuleSelect');
    if (!select) return;

    // Monta as opções a partir do menu lateral (respeita as permissões já aplicadas nele).
    const home = document.querySelector('#sidebar-wrapper .sidebar-home');
    if (home) select.add(new Option('Visão geral', home.href));
    document.querySelectorAll('#sidebar-wrapper details.sidebar-menu-group').forEach(function (group) {
      const label = (group.querySelector('summary')?.textContent || '').trim();
      const og = document.createElement('optgroup');
      og.label = label;
      group.querySelectorAll('.submenu-link').forEach(function (link) {
        const text = (link.textContent || '').trim();
        const opt = new Option(text === 'Dashboard' ? label + ' — Dashboard' : text, link.href);
        if (link.target === '_blank') opt.dataset.blank = '1';
        og.appendChild(opt);
      });
      if (og.children.length) select.appendChild(og);
    });

    const go = function (opt) {
      if (!opt || !opt.value) return;
      if (opt.dataset.blank) { window.open(opt.value, '_blank', 'noopener'); select.value = ''; return; }
      window.location.href = opt.value;
    };

    if (window.jQuery && jQuery.fn.select2) {
      jQuery(select).select2({
        width: '100%', placeholder: 'Ir para módulo...', allowClear: false,
        language: { noResults: function () { return 'Nenhum módulo encontrado'; } }
      }).on('select2:select', function () { go(select.options[select.selectedIndex]); });
    } else {
      select.addEventListener('change', function () { go(select.options[select.selectedIndex]); });
    }
  });
</script>
