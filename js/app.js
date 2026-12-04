document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) lucide.createIcons();

    const params = new URLSearchParams(window.location.search);
    const messages = {
        bienvenido: 'Sesión iniciada correctamente.',
        registro_ok: 'Cuenta creada y guardada en MySQL.',
        logout: 'Sesión cerrada.',
        solicitud_enviada: 'Solicitud guardada en la base de datos.',
        visita_agendada: 'Visita agendada correctamente.',
        visita_cancelada: 'Visita cancelada.',
        proceso_creado: 'Proceso de compra/arriendo registrado.',
        inmueble_creado: 'Inmueble creado en MySQL.',
        inmueble_editado: 'Inmueble actualizado en MySQL.',
        inmueble_eliminado: 'Inmueble eliminado de MySQL.',
        estado_actualizado: 'Estado actualizado correctamente.'
    };
    const errors = {
        credenciales: 'Correo o contraseña incorrectos.',
        correo_existente: 'Ese correo ya está registrado.',
        campos_vacios: 'Completa todos los campos obligatorios.',
        codigo_admin: 'Código de autorización incorrecto (usa HOMEBIT-99).',
        requiere_cliente: 'Inicia sesión como Cliente para continuar.',
        sin_permiso: 'Acceso exclusivo para Administradores.',
        solicitud_invalida: 'Revisa los datos del formulario de contacto.'
    };

    const msgKey = params.get('msg');
    const errKey = params.get('error');
    if (msgKey && messages[msgKey]) showToast('Homebit', messages[msgKey], 'success');
    if (errKey && errors[errKey]) showToast('Atención', errors[errKey], 'error');
});

function showToast(title, message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const color = type === 'error' ? 'bg-red-700 border-red-300' : 'bg-hb-navy border-hb-turquoise';
    const toast = document.createElement('div');
    toast.className = `pointer-events-auto rounded-2xl border px-4 py-3 text-white shadow-2xl ${color}`;
    toast.innerHTML = `<p class="text-xs font-bold">${title}</p><p class="text-[11px] opacity-90 mt-0.5">${message}</p>`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

function openModalById(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    if (window.lucide) lucide.createIcons();
}

function closeModalById(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function toggleLoginDropdown(e) {
    if (e) e.stopPropagation();
    document.getElementById('login-dropdown-menu')?.classList.toggle('hidden');
}

function toggleMobileMenu() {
    document.getElementById('mobile-menu')?.classList.toggle('hidden');
}

function openAuthModal(role = 'Cliente', mode = 'login') {
    document.getElementById('login-dropdown-menu')?.classList.add('hidden');
    setAuthMode(role, mode);
    openModalById('auth-modal');
}

function setAuthMode(role, mode) {
    const isAdmin = role === 'Administrador';
    const isRegister = !isAdmin && mode === 'register';

    document.getElementById('auth-input-role').value = isAdmin ? 'Administrador' : 'Cliente';
    document.getElementById('auth-input-mode').value = isRegister ? 'register' : 'login';
    document.getElementById('auth-modal-heading').textContent = isAdmin
        ? 'Acceso Administrador'
        : (isRegister ? 'Crear Cuenta de Cliente' : 'Portal Clientes');

    const btnClient = document.getElementById('tab-role-client');
    const btnAdmin = document.getElementById('tab-role-admin');
    if (btnClient && btnAdmin) {
        btnClient.className = isAdmin
            ? 'py-2 px-3 rounded-lg text-xs font-semibold text-hb-navy hover:text-hb-primary transition-all'
            : 'py-2 px-3 rounded-lg text-xs font-semibold bg-hb-primary text-white shadow-sm transition-all';
        btnAdmin.className = isAdmin
            ? 'py-2 px-3 rounded-lg text-xs font-semibold bg-hb-navy text-white shadow-sm transition-all'
            : 'py-2 px-3 rounded-lg text-xs font-semibold text-hb-navy hover:text-hb-primary transition-all';
    }

    const subLogin = document.getElementById('subtab-mode-login');
    const subRegister = document.getElementById('subtab-mode-register');
    if (subLogin && subRegister) {
        subLogin.className = isRegister
            ? 'font-medium text-hb-navy-light pb-1 transition-all'
            : 'font-semibold text-hb-navy border-b-2 border-hb-turquoise pb-1 transition-all';
        subRegister.className = isRegister
            ? 'font-semibold text-hb-navy border-b-2 border-hb-turquoise pb-1 transition-all'
            : 'font-medium text-hb-navy-light pb-1 transition-all';
    }

    document.getElementById('auth-register-fields').classList.toggle('hidden', !isRegister);
    document.getElementById('auth-admin-code-group').classList.toggle('hidden', !isAdmin);
    document.getElementById('client-subtabs').classList.toggle('hidden', isAdmin);
    document.getElementById('auth-submit-text').textContent = isAdmin
        ? 'Ingresar como Administrador'
        : (isRegister ? 'Crear Cuenta' : 'Ingresar al Portal');
}

function fillDemoCredentials(type) {
    if (type === 'admin') {
        setAuthMode('Administrador', 'login');
        document.getElementById('auth-email').value = 'admin@homebit.com';
        document.getElementById('auth-password').value = 'password';
        document.getElementById('auth-admin-code').value = 'HOMEBIT-99';
    } else {
        setAuthMode('Cliente', 'login');
        document.getElementById('auth-email').value = 'cliente@homebit.com';
        document.getElementById('auth-password').value = 'password';
    }
}

function filterPropertiesDOM() {
    const city = document.getElementById('search-location')?.value || 'all';
    const type = document.getElementById('search-type')?.value || 'all';
    const budget = document.getElementById('search-budget')?.value || 'all';
    const keyword = (document.getElementById('catalog-keyword-input')?.value || '').trim().toLowerCase();

    let visibleCount = 0;
    document.querySelectorAll('.property-card-item').forEach(card => {
        const matchCity = city === 'all' || card.dataset.city === city;
        const matchType = type === 'all' || card.dataset.type === type;
        const matchBudget = budget === 'all' || Number(card.dataset.price) <= Number(budget);
        const matchKey = !keyword || card.dataset.search.includes(keyword);

        const show = matchCity && matchType && matchBudget && matchKey;
        card.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    const countLabel = document.getElementById('catalog-count-label');
    if (countLabel) countLabel.textContent = `Mostrando ${visibleCount} inmuebles publicados en Homebit`;
}

function applyQuickFilter(type) {
    const sel = document.getElementById('search-type');
    if (sel) sel.value = type;
    filterPropertiesDOM();
}

function resetFilters() {
    if (document.getElementById('search-location')) document.getElementById('search-location').value = 'all';
    if (document.getElementById('search-type')) document.getElementById('search-type').value = 'all';
    if (document.getElementById('search-budget')) document.getElementById('search-budget').value = 'all';
    if (document.getElementById('catalog-keyword-input')) document.getElementById('catalog-keyword-input').value = '';
    filterPropertiesDOM();
}

function openDetailFromCard(btn) {
    const card = btn.closest('.property-card-item');
    if (!card) return;
    document.getElementById('detail-img').src = card.dataset.foto;
    document.getElementById('detail-estado').textContent = card.dataset.estado;
    document.getElementById('detail-tipo').textContent = card.dataset.type;
    document.getElementById('detail-ubicacion').textContent = `${card.dataset.city} • ${card.dataset.direccion}`;
    document.getElementById('detail-titulo').textContent = card.dataset.titulo;
    document.getElementById('detail-precio').textContent = card.dataset.precioFmt;
    document.getElementById('detail-desc').textContent = card.dataset.desc;
    document.getElementById('detail-id-proceso').value = card.dataset.id;
    document.getElementById('detail-id-visita').value = card.dataset.id;
    openModalById('property-detail-modal');
}

function openEditFromRow(btn) {
    const row = btn.closest('.admin-prop-row');
    if (!row) return;
    document.getElementById('edit-prop-id').value = row.dataset.id;
    document.getElementById('edit-prop-titulo').value = row.dataset.titulo;
    document.getElementById('edit-prop-tipo').value = row.dataset.type;
    document.getElementById('edit-prop-ciudad').value = row.dataset.city;
    document.getElementById('edit-prop-direccion').value = row.dataset.direccion;
    document.getElementById('edit-prop-precio').value = row.dataset.price;
    document.getElementById('edit-prop-estado').value = row.dataset.estado;
    document.getElementById('edit-prop-foto').value = row.dataset.foto;
    document.getElementById('edit-prop-descripcion').value = row.dataset.desc;
    openModalById('edit-property-modal');
}

function openWhatsAppQuick(customText) {
    const msg = customText || 'Hola Homebit, quisiera recibir asesoría sobre las propiedades disponibles.';
    window.open(`https://wa.me/573175329929?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
}