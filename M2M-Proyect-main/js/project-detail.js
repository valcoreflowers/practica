/**
 * Gestor de Detalles del Proyecto
 * 
 * Clase principal para manejar la vista de detalles de proyecto,
 * navegación jerárquica de categorías y gestión de campos personalizados.
 * 
 * @author Carlos Duron
 * @version 3.0 - COMPLETO CON TODOS LOS MÉTODOS IMPLEMENTADOS
 */
class ProjectDetailManager {
    constructor() {
        this.projectId = new URLSearchParams(window.location.search).get('id');
        this.project = null;
        this.categories = [];
        this.currentParentId = null;
        this.currentCategory = null;
        this.categoryPath = [];
        this.editingCategoryId = null;
        this.editingFieldId = null;
        this.subcategoriesCache = {};

        // Configuración
        this.config = {
            apiBaseUrl: 'api',
            refreshInterval: 30000,
            autoSave: true,
            maxWaitTime: 10000,
            checkInterval: 50,
            debug: true // Activar para desarrollo
        };

        // Estado de inicialización
        this.isInitialized = false;
        this.initPromise = null;

        this.log('📦 ProjectDetailManager creado');
    }

    /**
     * Log condicional - solo muestra si debug está activo
     */
    log(message, ...args) {
        if (this.config.debug) {
            console.log(message, ...args);
        }
    }

    /**
     * Log importante - siempre se muestra
     */
    logImportant(message, ...args) {
        console.log(message, ...args);
    }

    /**
     * Método público para inicializar - llamar externamente
     */
    async initialize() {
        if (this.isInitialized || this.initPromise) {
            return this.initPromise;
        }

        this.logImportant('🚀 Iniciando ProjectDetailManager...');

        this.initPromise = this.init();
        return this.initPromise;
    }

    /**
     * Inicialización principal con validación de DOM
     */
    async init() {
        try {
            // Validar ID de proyecto
            if (!this.projectId || !this.isValidId(this.projectId)) {
                this.showNotification('ID de proyecto inválido', 'error');
                setTimeout(() => window.location.href = 'projects.php', 2000);
                throw new Error('ID de proyecto inválido');
            }

            // Esperar a que el DOM esté completamente listo
            this.log('⏳ Esperando DOM...');
            await this.waitForDOM();
            this.log('✅ DOM listo');

            // Configurar eventos solo después de que el DOM esté listo
            this.log('🔗 Configurando eventos...');
            this.bindEvents();
            this.logImportant('✅ Eventos configurados');

            // Cargar datos del proyecto
            this.log('📊 Cargando datos del proyecto...');
            await this.loadProject();
            this.logImportant('✅ Proyecto cargado completamente');

            this.isInitialized = true;
            return true;
        } catch (error) {
            console.error('💥 Error en inicialización:', error);
            this.handleError('Error en inicialización', error);
            throw error;
        }
    }

    /**
     * Esperar a que el DOM esté completamente cargado
     */
    async waitForDOM() {
        return new Promise((resolve, reject) => {
            const startTime = Date.now();

            const checkDOM = () => {
                const currentTime = Date.now();

                // Timeout de seguridad
                if (currentTime - startTime > this.config.maxWaitTime) {
                    console.warn('⚠️ Timeout esperando DOM, continuando...');
                    resolve();
                    return;
                }

                // Verificar estado del documento
                if (document.readyState === 'complete') {
                    this.log('✅ Document ready state: complete');
                    resolve();
                    return;
                }

                // Verificar elementos críticos específicos de project-detail.php
                const criticalElements = [
                    'projectContent',
                    'loadingProject',
                    'projectTabs',
                    'categoriesGrid',
                    'categoryBreadcrumb',
                    'projectTitle'
                ];

                const elementsFound = criticalElements.map(id => {
                    const element = document.getElementById(id);
                    const found = element !== null;
                    if (!found) {
                        this.log(`⏳ Esperando elemento: ${id}`);
                    }
                    return found;
                });

                const allElementsFound = elementsFound.every(found => found);

                if (allElementsFound) {
                    this.log('✅ Todos los elementos críticos encontrados');
                    setTimeout(resolve, 100);
                    return;
                }

                setTimeout(checkDOM, this.config.checkInterval);
            };

            checkDOM();
        });
    }

    /**
     * Configurar eventos de la interfaz
     */
    bindEvents() {
        try {
            this.log('🔗 Iniciando configuración de eventos...');

            // Navegación
            const navEvents = this.bindNavigationEvents();
            this.log(`📍 Eventos de navegación: ${navEvents} configurados`);

            // Gestión de categorías
            const categoryEvents = this.bindCategoryEvents();
            this.log(`📁 Eventos de Procesos: ${categoryEvents} configurados`);

            // Gestión de campos
            const fieldEvents = this.bindFieldEvents();
            this.log(`📝 Eventos de campos: ${fieldEvents} configurados`);

            // Pestañas
            const tabEvents = this.bindTabEvents();
            this.log(`📑 Eventos de pestañas: ${tabEvents} configurados`);

            // Eventos globales
            this.bindGlobalEvents();
            this.log('🌐 Eventos globales configurados');

            this.log('✅ Todos los eventos configurados correctamente');
        } catch (error) {
            console.error('❌ Error configurando eventos:', error);
            throw error;
        }
    }

    /**
     * Eventos de navegación con validaciones
     */
    bindNavigationEvents() {
        let count = 0;

        if (this.safeAddEventListener('backToParentBtn', 'click', () => {
            this.navigateToParent();
        })) count++;

        if (this.safeAddEventListener('backToCategoriesBtn', 'click', () => {
            this.goToProjectCategories();
        })) count++;

        return count;
    }

    /**
     * Eventos de categorías con validaciones
     */
    bindCategoryEvents() {
        let count = 0;

        // Crear categoría
        if (this.safeAddEventListener('addCategoryBtn', 'click', () => {
            this.openCategoryModal();
        })) count++;

        if (this.safeAddEventListener('createFirstCategoryBtn', 'click', () => {
            this.openCategoryModal();
        })) count++;

        if (this.safeAddEventListener('addSubcategoryDetailBtn', 'click', () => {
            this.openCategoryModal(this.currentCategory?.id);
        })) count++;

        // Guardar categoría
        if (this.safeAddEventListener('saveCategory', 'click', () => {
            this.saveCategory();
        })) count++;


        // Acciones de categoría
        if (this.safeAddEventListener('editCategoryDetailBtn', 'click', () => {
            if (this.currentCategory) {
                this.editCategory(this.currentCategory.id);
            }
        })) count++;

        if (this.safeAddEventListener('deleteCategoryDetailBtn', 'click', () => {
            if (this.currentCategory) {
                this.deleteCategory(this.currentCategory.id);
            }
        })) count++;

        if (this.safeAddEventListener('updateStatusBtn', 'click', () => {
            if (this.currentCategory) {
                this.showStatusUpdateModal(this.currentCategory);
            }
        })) count++;

        // Reset modal cuando se cierra
        if (this.safeAddEventListener('categoryModal', 'hidden.bs.modal', () => {
            this.resetCategoryModal();
        })) count++;

        return count;
    }

    /**
     * Eventos de campos personalizados con validaciones
     */
    bindFieldEvents() {
        let count = 0;

        if (this.safeAddEventListener('addFieldBtn', 'click', () => {
            this.openFieldModal();
        })) count++;

        if (this.safeAddEventListener('saveField', 'click', () => {
            this.saveField();
        })) count++;

        if (this.safeAddEventListener('fieldType', 'change', (e) => {
            this.toggleFieldOptions(e.target.value);
        })) count++;

        if (this.safeAddEventListener('fieldModal', 'hidden.bs.modal', () => {
            this.resetFieldModal();
        })) count++;

        return count;
    }

    /**
     * Eventos de pestañas con validaciones
     */
    bindTabEvents() {
        let count = 0;

        const tabsContainer = this.safeGetElement('projectTabs');
        if (tabsContainer) {
            tabsContainer.addEventListener('shown.bs.tab', (e) => {
                const targetTab = e.target?.getAttribute('data-bs-target') || e.target?.getAttribute('href');
                this.onTabChange(targetTab);
            });
            count = 1;
        } else {
            console.warn('⚠️ Contenedor de tabs (projectTabs) no encontrado');
        }

        return count;
    }

    /**
     * Eventos globales
     */
    bindGlobalEvents() {
        document.addEventListener('keydown', (e) => {
            this.handleKeyboardShortcuts(e);
        });

        if (this.config.autoSave) {
            this.setupAutoSave();
        }

        this.setupAutoRefresh();
    }

    /**
     * Método auxiliar para agregar event listeners de forma segura
     */
    safeAddEventListener(elementId, event, handler) {
        try {
            const element = document.getElementById(elementId);
            if (element) {
                element.addEventListener(event, handler);
                this.log(`✅ Evento ${event} agregado a ${elementId}`);
                return true;
            } else {
                this.log(`⚠️ Elemento no encontrado: ${elementId}`);
                return false;
            }
        } catch (error) {
            console.error(`❌ Error agregando evento ${event} a ${elementId}:`, error);
            return false;
        }
    }

    /**
     * Método auxiliar para establecer contenido de forma segura
     */
    safeSetContent(elementId, content, property = 'textContent') {
        try {
            const element = document.getElementById(elementId);
            if (element) {
                element[property] = content;
                this.log(`✅ Contenido establecido en ${elementId}: ${content}`);
                return true;
            } else {
                this.log(`⚠️ Elemento no encontrado para contenido: ${elementId}`);
                return false;
            }
        } catch (error) {
            console.error(`❌ Error estableciendo contenido en ${elementId}:`, error);
            return false;
        }
    }

    /**
     * Método auxiliar para obtener elemento de forma segura
     */
    safeGetElement(elementId) {
        try {
            const element = document.getElementById(elementId);
            if (!element) {
                this.log(`⚠️ Elemento no encontrado: ${elementId}`);
            }
            return element;
        } catch (error) {
            console.error(`❌ Error obteniendo elemento ${elementId}:`, error);
            return null;
        }
    }

    // ==================== CARGA DE DATOS ====================

    /**
     * Cargar información del proyecto con validaciones
     */
    async loadProject() {
        try {
            this.log('🔄 Cargando proyecto:', this.projectId);

            const response = await this.apiCall(`/projects/${this.projectId}`);

            if (response.success) {
                this.project = response.data;
                this.logImportant('✅ Proyecto cargado:', this.project.name);

                this.renderProjectInfo();
                await this.loadCategories();
            } else {
                throw new Error(response.message || 'Error al cargar el proyecto');
            }
        } catch (error) {
            this.handleError('Error al cargar el proyecto', error);
            setTimeout(() => window.location.href = 'projects.php', 3000);
        } finally {
            this.hideLoading();
        }
    }

    /**
     * Cargar categorías con filtros opcionales
     */
    async loadCategories(parentId = null) {
        try {
            this.showCategoriesLoading();

            const url = parentId
                ? `/categories?project_id=${this.projectId}&parent_id=${parentId}`
                : `/projects/${this.projectId}/categories`;

            this.log('🔄 Cargando procesos desde:', url);

            const response = await this.apiCall(url);

            if (response.success) {
                this.categories = response.data;
                this.currentParentId = parentId;
                this.logImportant('✅ procesos cargados:', this.categories.length);

                this.renderCategoriesGrid();
                this.updateBreadcrumb();
                this.updateCategoriesCount();
                this.updateNavigationUI();
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.handleError('Error al cargar procesos', error);
        } finally {
            this.hideCategoriesLoading();
        }
    }

    // ==================== RENDERIZADO SEGURO ====================

    /**
     * Renderizar información del proyecto con validaciones
     */
    renderProjectInfo() {
        if (!this.project) {
            console.warn('⚠️ No hay proyecto para renderizar');
            return;
        }

        this.log('🎨 Renderizando información del proyecto');

        const totalCategories =
            (this.project.total_categories !== undefined
                ? this.project.total_categories
                : (this.project.stats?.total_categories ?? 0));

        const progress = parseFloat(this.project.progress_percentage) || 0;

        const elements = {
            projectBreadcrumb: this.project.name,
            projectTitle: this.project.name,
            projectDescription: this.project.description || 'Sin descripción',
            projectStartDate: this.formatDate(this.project.start_date) || 'No definida',
            projectDeliveryDate: this.formatDate(this.project.delivery_date) || 'No definida',
            projectCategoriesCount: totalCategories
        };

        Object.entries(elements).forEach(([id, value]) => {
            this.safeSetContent(id, value);
        });

        // Guardar progreso normalizado para updateProjectProgress
        this.project.progress_percentage = progress;
        this.updateProjectProgress();
    }

    /**
     * Actualizar progreso del proyecto con validaciones
     */
    updateProjectProgress() {
        if (!this.project) return;

        const progress = this.project.progress_percentage || 0;

        // Actualizar barra de progreso
        const progressBar = this.safeGetElement('projectProgressBar');
        if (progressBar) {
            progressBar.style.width = `${progress}%`;
        }

        // Actualizar texto de progreso
        this.safeSetContent('projectProgressText', `${Math.round(progress)}%`);
    }

    /**
     * Renderizar grid de categorías con validaciones
     */
    renderCategoriesGrid() {
        const container = this.safeGetElement('categoriesGrid');
        const emptyState = this.safeGetElement('emptyCategoriesState');

        if (!container) {
            console.error('❌ Container de procesos no encontrado');
            return;
        }

        // Filtrar categorías del nivel actual
        const currentLevelCategories = this.categories.filter(
            cat => cat.parent_id == this.currentParentId
        );

        this.log('🎨 Renderizando', currentLevelCategories.length, 'procesos');

        if (currentLevelCategories.length === 0) {
            container.innerHTML = '';
            if (emptyState) {
                emptyState.style.display = 'block';
            }
            return;
        }

        if (emptyState) {
            emptyState.style.display = 'none';
        }

        const categoriesHtml = currentLevelCategories.map(category =>
            this.renderCategoryCard(category)
        ).join('');

        container.innerHTML = categoriesHtml;
        this.bindCategoryCardEvents();
    }

    /**
     * Renderizar tarjeta de categoría
     */
    renderCategoryCard(category) {
        // Usar el children_count que viene del backend
        const subcategoriesCount = parseInt(category.children_count) || 0;

        const trafficLight = this.getTrafficLightHtml(category);
        const statusBadge = this.getStatusBadge(category.status);
        const priorityBadge = this.getPriorityBadge(category.priority);
        const subBtnLabel = subcategoriesCount > 0
            ? `Ver subprocesos (${subcategoriesCount})`
            : 'Ver subprocesos';

        return `
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100 category-card" data-category-id="${category.id}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="category-icon">
                                <i class="fa-solid fa-folder text-warning fs-3"></i>
                            </div>
                            ${trafficLight}
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-ellipsis-vertical"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#" onclick="window.projectDetailManager.viewCategoryDetail(${category.id})">
                                    <i class="fa-solid fa-eye me-2"></i>Ver detalles
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="window.projectDetailManager.editCategory(${category.id})">
                                    <i class="fa-solid fa-pen me-2"></i>Editar
                                </a></li>
                                <li><a class="dropdown-item" href="#" onclick="window.projectDetailManager.openCategoryModal(${category.id})">
                                    <i class="fa-solid fa-plus me-2"></i>Agregar subproceso
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="#" onclick="window.projectDetailManager.deleteCategory(${category.id})">
                                    <i class="fa-solid fa-trash me-2"></i>Eliminar
                                </a></li>
                            </ul>
                        </div>
                    </div>

                    <h6 class="card-title mb-2">${this.escapeHtml(category.name)}</h6>
                    <p class="card-text text-secondary small mb-3">
                        ${this.escapeHtml(category.description) || 'Sin descripción'}
                    </p>

                    <div class="mb-3">
                        <div class="d-flex gap-2 mb-2">
                            ${statusBadge}
                            ${priorityBadge}
                        </div>
                        <div class="progress mb-1" style="height:4px;">
                            <div class="progress-bar" style="width:${category.progress_percentage || 0}%"></div>
                        </div>
                        <small class="text-muted">${Math.round(category.progress_percentage || 0)}% completado</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <small class="text-muted">
                            <i class="fa-solid fa-calendar me-1"></i>${this.formatDate(category.start_date) || 'No definida'} - ${this.formatDate(category.delivery_date) || 'No definida'}
                        </small>
                        <div class="d-flex gap-1">
                            ${subcategoriesCount > 0 ? `<span class="badge text-bg-primary">${subcategoriesCount} sub</span>` : ''}
                            ${category.fields_count > 0 ? `<span class="badge text-bg-success">${category.fields_count} campos</span>` : ''}
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="window.projectDetailManager.navigateToSubcategories(${category.id})">
                            <i class="fa-solid fa-folder-open me-2"></i>${subBtnLabel}
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="window.projectDetailManager.viewCategoryDetail(${category.id})">
                            <i class="fa-solid fa-cog me-2"></i>Gestionar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    }

    // ==================== MÉTODOS DE LOADING SEGUROS ====================

    hideLoading() {
        const loadingProject = this.safeGetElement('loadingProject');
        const projectContent = this.safeGetElement('projectContent');

        if (loadingProject) loadingProject.style.display = 'none';
        if (projectContent) projectContent.style.display = 'block';
    }

    showCategoriesLoading() {
        const loadingCategories = this.safeGetElement('loadingCategories');
        if (loadingCategories) loadingCategories.style.display = 'block';
    }

    hideCategoriesLoading() {
        const loadingCategories = this.safeGetElement('loadingCategories');
        if (loadingCategories) loadingCategories.style.display = 'none';
    }

    // ==================== NAVEGACIÓN JERÁRQUICA ====================

    /**
     * Navegar a las subcategorías de una categoría específica
     */
    async navigateToSubcategories(categoryId) {
        try {
            this.logImportant('🔄 Navegando a subprocesos de procesos:', categoryId);

            // Buscar la categoría padre
            const parentCategory = this.categories.find(cat => cat.id == categoryId);
            if (!parentCategory) {
                this.showNotification('Proceso no encontrado', 'error');
                return;
            }

            // Agregar a la ruta de navegación
            this.categoryPath.push(parentCategory);

            // Cargar subcategorías
            await this.loadCategories(categoryId);

            // Actualizar UI
            this.updateCurrentLevelInfo(parentCategory);
            this.showCategoriesView();

        } catch (error) {
            this.handleError('Error navegando a subproceso', error);
        }
    }

    /**
     * Navegar al nivel superior (categoría padre)
     */
    async navigateToParent() {
        try {
            this.logImportant('⬆️ Navegando al nivel superior');

            if (this.categoryPath.length === 0) {
                // Ya estamos en el nivel raíz
                return;
            }

            // Remover la última categoría del path
            this.categoryPath.pop();

            // Determinar el nuevo parent_id
            const newParentId = this.categoryPath.length > 0
                ? this.categoryPath[this.categoryPath.length - 1].id
                : null;

            // Cargar categorías del nivel superior
            await this.loadCategories(newParentId);

            // Actualizar UI
            const currentLevel = this.categoryPath.length > 0
                ? this.categoryPath[this.categoryPath.length - 1]
                : null;
            this.updateCurrentLevelInfo(currentLevel);
            this.showCategoriesView();

        } catch (error) {
            this.handleError('Error navegando al nivel superior', error);
        }
    }

    /**
     * Volver a las categorías principales del proyecto
     */
    async goToProjectCategories() {
        try {
            this.logImportant('🏠 Volviendo a procesos principales');

            // Limpiar el path de navegación
            this.categoryPath = [];
            this.currentCategory = null;

            // Cargar categorías principales
            await this.loadCategories(null);

            // Actualizar UI
            this.updateCurrentLevelInfo(null);
            this.showCategoriesView();

        } catch (error) {
            this.handleError('Error volviendo a procesos principales', error);
        }
    }

    /**
     * Navegar a una categoría específica en el breadcrumb
     */
    async navigateToCategory(categoryId) {
        try {
            this.logImportant('🔄 Navegando a proceso específico:', categoryId);

            // Encontrar la posición de la categoría en el path
            const categoryIndex = this.categoryPath.findIndex(cat => cat.id == categoryId);

            if (categoryIndex === -1) {
                this.showNotification('proceso no encontrado en la ruta', 'error');
                return;
            }

            // Truncar el path hasta esa categoría
            this.categoryPath = this.categoryPath.slice(0, categoryIndex + 1);

            // Cargar subcategorías de esa categoría
            await this.loadCategories(categoryId);

            // Actualizar UI
            const currentLevel = this.categoryPath[this.categoryPath.length - 1];
            this.updateCurrentLevelInfo(currentLevel);
            this.showCategoriesView();

        } catch (error) {
            this.handleError('Error navegando a proceso específico', error);
        }
    }

    /**
     * Ver detalles de una categoría específica
     */
    async viewCategoryDetail(categoryId) {
        try {
            this.logImportant('👁️ Viendo detalles de proceso:', categoryId);

            // Cargar información detallada de la categoría
            const response = await this.apiCall(`/categories/${categoryId}`);

            if (!response.success) {
                throw new Error(response.message);
            }

            this.currentCategory = response.data;

            // Mostrar vista de detalle
            this.showCategoryDetailView();

        } catch (error) {
            this.handleError('Error cargando detalles de proceso', error);
        }
    }

    /**
     * Mostrar vista de categorías (grid)
     */
    showCategoriesView() {
        const categoriesView = this.safeGetElement('categoryLevelsView');
        const detailView = this.safeGetElement('categoryDetailView');

        if (categoriesView) categoriesView.style.display = 'block';
        if (detailView) detailView.style.display = 'none';

        this.log('👁️ Mostrando vista de procesos');
    }

    /**
     * Mostrar vista de detalle de categoría
     */
    showCategoryDetailView() {
        const categoriesView = this.safeGetElement('categoryLevelsView');
        const detailView = this.safeGetElement('categoryDetailView');

        if (categoriesView) categoriesView.style.display = 'none';
        if (detailView) detailView.style.display = 'block';

        // Renderizar información de la categoría
        this.renderCategoryDetail();

        this.log('👁️ Mostrando vista de detalle de proceso');
    }

    /**
     * Renderizar detalles de la categoría actual
     */
    renderCategoryDetail() {
        if (!this.currentCategory) return;

        const category = this.currentCategory;

        // Título y tipo
        this.safeSetContent('categoryDetailTitle', category.name);
        const categoryType = category.parent_id ? 'Subproceso' : 'Proceso Principal';
        this.safeSetContent('categoryDetailType', categoryType);

        // Información detallada
        const infoHtml = `
            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Descripción:</strong><br>
                    <span class="text-secondary">${this.escapeHtml(category.description) || 'Sin descripción'}</span>
                </div>
                <div class="col-md-6">
                    <strong>Estado:</strong><br>
                    ${this.getStatusBadge(category.status)}
                </div>
                <div class="col-md-6">
                    <strong>Prioridad:</strong><br>
                    ${this.getPriorityBadge(category.priority)}
                </div>
                <div class="col-md-6">
                    <strong>Progreso:</strong><br>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" style="width: ${category.progress_percentage || 0}%"></div>
                    </div>
                    <small class="text-muted">${Math.round(category.progress_percentage || 0)}%</small>
                </div>
                <div class="col-md-6">
                    <strong>Fecha de inicio:</strong><br>
                    <span class="text-secondary">${this.formatDate(category.start_date) || 'No definida'}</span>
                </div>
                <div class="col-md-6">
                    <strong>Fecha de entrega:</strong><br>
                    <span class="text-secondary">${this.formatDate(category.delivery_date) || 'No definida'}</span>
                </div>
            </div>
        `;

        const infoContainer = this.safeGetElement('categoryDetailInfo');
        if (infoContainer) {
            infoContainer.innerHTML = infoHtml;
        }

        // Cargar campos personalizados
        this.loadCategoryFields(category.id);

        // Cargar subcategorías si las hay
        this.loadSubcategoriesList(category.id);
    }

    /**
     * Cargar campos personalizados de una categoría
     */
    async loadCategoryFields(categoryId) {
        try {
            const response = await this.apiCall(`/categories/${categoryId}/fields`);
            if (response.success) {
                this.renderCategoryFields(response.data);
            }
        } catch (error) {
            console.error('Error cargando campos:', error);
        }
    }

    /**
     * Renderizar campos personalizados
     */
    renderCategoryFields(fields) {
        const container = this.safeGetElement('categoryFields');
        if (!container) return;

        if (fields.length === 0) {
            container.innerHTML = '<p class="text-secondary small">No hay campos personalizados configurados.</p>';
            return;
        }

        const fieldsHtml = fields.map(field => `
            <div class="mb-3">
                <label class="form-label fw-semibold">${this.escapeHtml(field.name)}</label>
                ${this.renderFieldInput(field)}
                ${field.description ? `<small class="form-text text-muted">${this.escapeHtml(field.description)}</small>` : ''}
            </div>
        `).join('');

        container.innerHTML = fieldsHtml;
    }

    /**
     * Renderizar input de campo según su tipo
     */
    renderFieldInput(field) {
        const value = field.value || '';
        const required = field.is_required ? 'required' : '';

        switch (field.type) {
            case 'textarea':
                return `<textarea class="form-control" data-field-id="${field.id}" ${required}>${this.escapeHtml(value)}</textarea>`;
            case 'select':
                const options = field.options ? field.options.split(',') : [];
                const optionsHtml = options.map(option =>
                    `<option value="${this.escapeHtml(option.trim())}" ${value === option.trim() ? 'selected' : ''}>${this.escapeHtml(option.trim())}</option>`
                ).join('');
                return `<select class="form-select" data-field-id="${field.id}" ${required}><option value="">Seleccionar...</option>${optionsHtml}</select>`;
            case 'checkbox':
                return `<div class="form-check"><input class="form-check-input" type="checkbox" data-field-id="${field.id}" ${value === '1' ? 'checked' : ''} ${required}><label class="form-check-label">Sí</label></div>`;
            case 'date':
                return `<input type="date" class="form-control" data-field-id="${field.id}" value="${this.escapeHtml(value)}" ${required}>`;
            case 'number':
                return `<input type="number" class="form-control" data-field-id="${field.id}" value="${this.escapeHtml(value)}" ${required}>`;
            default:
                return `<input type="text" class="form-control" data-field-id="${field.id}" value="${this.escapeHtml(value)}" ${required}>`;
        }
    }

    /**
     * Cargar lista de subcategorías
     */
    async loadSubcategoriesList(categoryId) {
        try {
            // Usar caché si existe
            if (this.subcategoriesCache[categoryId]) {
                this.renderSubcategoriesList(this.subcategoriesCache[categoryId]);
                return;
            }
            // Llamar API para hijos directos
            const response = await this.apiCall(`/categories?project_id=${this.projectId}&parent_id=${categoryId}`);
            if (response.success) {
                this.subcategoriesCache[categoryId] = response.data;
                this.renderSubcategoriesList(response.data);
            } else {
                this.renderSubcategoriesList([]);
            }
        } catch (error) {
            console.error('Error cargando subprocesos:', error);
            this.renderSubcategoriesList([]);
        }
    }

    /**
     * Renderizar lista de subcategorías
     */
    renderSubcategoriesList(subcategories) {
        const container = this.safeGetElement('subcategoriesList');
        if (!container) return;

        if (subcategories.length === 0) {
            container.innerHTML = '<p class="text-secondary small">No hay subprocesos.</p>';
            return;
        }

        const subcategoriesHtml = subcategories.map(sub => `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <strong>${this.escapeHtml(sub.name)}</strong><br>
                    <small class="text-secondary">${this.getStatusBadge(sub.status)}</small>
                </div>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" onclick="window.projectDetailManager.viewCategoryDetail(${sub.id})">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                    <button class="btn btn-outline-secondary" onclick="window.projectDetailManager.navigateToSubcategories(${sub.id})">
                        <i class="fa-solid fa-folder-open"></i>
                    </button>
                </div>
            </div>
        `).join('');

        container.innerHTML = subcategoriesHtml;
    }

    /**
     * Actualizar información del nivel actual
     */
    updateCurrentLevelInfo(currentCategory) {
        if (currentCategory) {
            this.safeSetContent('currentLevelTitle', `Subprocesos de: ${currentCategory.name}`);
            this.safeSetContent('currentLevelDescription', `Explora los subprocesos de "${currentCategory.name}"`);
        } else {
            this.safeSetContent('currentLevelTitle', 'Procesos Principales');
            this.safeSetContent('currentLevelDescription', 'Organiza tu proyecto en procesos y subprocesos');
        }
    }

    /**
     * Actualizar UI de navegación
     */
    updateNavigationUI() {
        const backButton = this.safeGetElement('backToParentBtn');

        if (backButton) {
            if (this.categoryPath.length > 0) {
                backButton.style.display = 'inline-block';
                const parentName = this.categoryPath.length > 1
                    ? this.categoryPath[this.categoryPath.length - 2].name
                    : 'Procesos Principales';
                backButton.innerHTML = `<i class="fa-solid fa-arrow-up me-2"></i>Volver a: ${parentName}`;
            } else {
                backButton.style.display = 'none';
            }
        }

        this.log('🧭 UI de navegación actualizada');
    }

    // ==================== GESTIÓN DE CATEGORÍAS ====================

    /**
     * Abrir modal para crear/editar categoría
     */
    openCategoryModal(parentId = null) {
        this.logImportant('📝 Abriendo modal de proceso, parent:', parentId);

        try {
            // Resetear el modal primero
            this.resetCategoryModal();

            // Configurar el modal según el contexto
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('categoryModal'));
            const modalTitle = this.safeGetElement('categoryModalTitle');
            const parentIdField = this.safeGetElement('categoryParentId');

            if (parentId) {
                // Modo: Crear subcategoría
                const parentCategory = this.categories.find(cat => cat.id == parentId) ||
                    this.categoryPath.find(cat => cat.id == parentId) ||
                    this.currentCategory;

                if (modalTitle) {
                    modalTitle.textContent = parentCategory ?
                        `Nuevo subproceso de: ${parentCategory.name}` :
                        'Nuevo subproceso';
                }

                if (parentIdField) {
                    parentIdField.value = parentId;
                }

                this.editingCategoryId = null;
            } else {
                // Modo: Crear categoría principal
                if (modalTitle) {
                    modalTitle.textContent = 'Nuevo proceso';
                }

                if (parentIdField) {
                    parentIdField.value = this.currentParentId || '';
                }

                this.editingCategoryId = null;
            }

            // Mostrar el modal
            modal.show();

            // Enfocar el primer campo
            setTimeout(() => {
                const nameField = this.safeGetElement('categoryName');
                if (nameField) nameField.focus();
            }, 300);

        } catch (error) {
            this.handleError('Error abriendo modal de proceso', error);
        }
    }

    /**
     * Editar categoría existente
     */
    async editCategory(categoryId) {
        this.logImportant('✏️ Editando proceso:', categoryId);

        try {
            // Cargar datos de la categoría
            const response = await this.apiCall(`/categories/${categoryId}`);

            if (!response.success) {
                throw new Error(response.message);
            }

            const category = response.data;
            this.editingCategoryId = categoryId;

            // Configurar el modal en modo edición
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('categoryModal'));
            const modalTitle = this.safeGetElement('categoryModalTitle');

            if (modalTitle) {
                modalTitle.textContent = `Editar: ${category.name}`;
            }

            // Llenar los campos con los datos existentes
            this.safeSetContent('categoryName', category.name, 'value');
            this.safeSetContent('categoryDescription', category.description || '', 'value');
            this.safeSetContent('categoryStatus', category.status, 'value');
            this.safeSetContent('categoryPriority', category.priority, 'value');
            this.safeSetContent('categoryStartDate', category.start_date || '', 'value');
            this.safeSetContent('categoryDeliveryDate', category.delivery_date || '', 'value');
            this.safeSetContent('categoryParentId', category.parent_id || '', 'value');

            // Mostrar el modal
            modal.show();

        } catch (error) {
            this.handleError('Error cargando datos del proceso', error);
        }
    }

    /**
     * Guardar categoría (crear o actualizar)
     */
    async saveCategory() {
        this.logImportant('💾 Guardando proceso');
        try {
            const formData = {
                name: this.safeGetElement('categoryName')?.value.trim(),
                description: this.safeGetElement('categoryDescription')?.value.trim(),
                status: this.safeGetElement('categoryStatus')?.value,
                priority: this.safeGetElement('categoryPriority')?.value,
                start_date: this.safeGetElement('categoryStartDate')?.value || null,
                delivery_date: this.safeGetElement('categoryDeliveryDate')?.value || null,
                parent_id: this.safeGetElement('categoryParentId')?.value || null,
                project_id: this.projectId
            };
            if (!formData.name || formData.name.length < 3) {
                this.showNotification('Nombre inválido', 'error');
                return;
            }
            if (formData.start_date && formData.delivery_date &&
                new Date(formData.start_date) > new Date(formData.delivery_date)) {
                this.showNotification('Rango de fechas inválido', 'error');
                return;
            }
            const isEditing = this.editingCategoryId !== null;
            const url = isEditing ? `/categories/${this.editingCategoryId}` : '/categories';
            const method = isEditing ? 'PUT' : 'POST';
            const response = await this.apiCall(url, {
                method,
                body: JSON.stringify(formData)
            });
            if (response.success) {
                this.showNotification(isEditing ? 'procesos actualizado' : 'Proceso creado', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('categoryModal'));
                if (modal) modal.hide();
                // Invalidar caché del padre afectado
                const parentIdKey = formData.parent_id || 'root';
                if (formData.parent_id) {
                    delete this.subcategoriesCache[formData.parent_id];
                } else {
                    // raíz
                    Object.keys(this.subcategoriesCache).forEach(k => {
                        if (k === 'root') delete this.subcategoriesCache[k];
                    });
                }
                await this.loadCategories(this.currentParentId);
                if (isEditing && this.currentCategory && this.currentCategory.id == this.editingCategoryId) {
                    await this.viewCategoryDetail(this.editingCategoryId);
                }
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.handleError('Error guardando proceso', error);
        }
    }

    /**
     * Eliminar categoría
     */
    async deleteCategory(categoryId) {
        this.logImportant('🗑️ Eliminando proceso:', categoryId);
        try {
            const category = this.categories.find(c => c.id == categoryId) || this.currentCategory;
            if (!category) {
                this.showNotification('Proceso no encontrado', 'error');
                return;
            }
            if (!confirm(`¿Eliminar "${category.name}"?`)) return;
            const response = await this.apiCall(`/categories/${categoryId}`, { method: 'DELETE' });
            if (response.success) {
                this.showNotification('proceso eliminado', 'success');
                // Invalidar caché del padre
                if (category.parent_id) {
                    delete this.subcategoriesCache[category.parent_id];
                } else {
                    delete this.subcategoriesCache['root'];
                }
                if (this.currentCategory && this.currentCategory.id == categoryId) {
                    this.currentCategory = null;
                    this.showCategoriesView();
                }
                await this.loadCategories(this.currentParentId);
            } else {
                throw new Error(response.message);
            }
        } catch (error) {
            this.handleError('Error eliminando proceso', error);
        }
    }

    /**
     * Resetear modal de categoría
     */
    resetCategoryModal() {
        this.log('🔄 Reseteando modal de procesos');

        try {
            // Limpiar campos
            const fields = [
                'categoryName',
                'categoryDescription',
                'categoryStartDate',
                'categoryDeliveryDate',
                'categoryParentId'
            ];

            fields.forEach(fieldId => {
                const field = this.safeGetElement(fieldId);
                if (field) field.value = '';
            });

            // Resetear selects a valores por defecto
            this.safeSetContent('categoryStatus', 'not_started', 'value');
            this.safeSetContent('categoryPriority', 'medium', 'value');

            // Limpiar estado de edición
            this.editingCategoryId = null;

            // Limpiar clases de validación
            const form = this.safeGetElement('categoryForm');
            if (form) {
                form.classList.remove('was-validated');
            }

        } catch (error) {
            console.error('Error reseteando modal de procesos:', error);
        }
    }

    // ==================== GESTIÓN DE CAMPOS PERSONALIZADOS ====================

    /**
     * Abrir modal para crear campo personalizado
     */
    openFieldModal() {
        this.logImportant('📝 Abriendo modal de campo');

        try {
            if (!this.currentCategory) {
                this.showNotification('Selecciona un proceso primero', 'error');
                return;
            }

            // Resetear el modal
            this.resetFieldModal();

            // Configurar el modal
            const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('fieldModal'));
            const modalTitle = this.safeGetElement('fieldModalTitle');

            if (modalTitle) {
                modalTitle.textContent = `Nuevo campo para: ${this.currentCategory.name}`;
            }

            // Configurar el tipo por defecto
            this.toggleFieldOptions('text');

            // Mostrar el modal
            modal.show();

            // Enfocar el primer campo
            setTimeout(() => {
                const nameField = this.safeGetElement('fieldName');
                if (nameField) nameField.focus();
            }, 300);

        } catch (error) {
            this.handleError('Error abriendo modal de campo', error);
        }
    }

    /**
     * Guardar campo personalizado
     */
    async saveField() {
        this.logImportant('💾 Guardando campo');

        try {
            if (!this.currentCategory) {
                this.showNotification('No hay procesos seleccionado', 'error');
                return;
            }

            // Recopilar datos del formulario
            const formData = {
                name: this.safeGetElement('fieldName')?.value.trim(),
                description: this.safeGetElement('fieldDescription')?.value.trim(),
                type: this.safeGetElement('fieldType')?.value,
                is_required: this.safeGetElement('fieldRequired')?.checked || false,
                options: this.safeGetElement('fieldOptions')?.value.trim() || null,
                category_id: this.currentCategory.id
            };

            // Validaciones
            if (!formData.name) {
                this.showNotification('El nombre del campo es obligatorio', 'error');
                return;
            }

            if (formData.name.length < 2) {
                this.showNotification('El nombre debe tener al menos 2 caracteres', 'error');
                return;
            }

            if (formData.type === 'select' && !formData.options) {
                this.showNotification('Las opciones son requeridas para campos de selección', 'error');
                return;
            }

            // Enviar datos
            const response = await this.apiCall('/category-fields', {
                method: 'POST',
                body: JSON.stringify(formData)
            });

            if (response.success) {
                this.showNotification('Campo creado exitosamente', 'success');

                // Cerrar modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('fieldModal'));
                if (modal) modal.hide();

                // Recargar campos de la categoría actual
                await this.loadCategoryFields(this.currentCategory.id);

            } else {
                throw new Error(response.message);
            }

        } catch (error) {
            this.handleError('Error guardando campo', error);
        }
    }

    /**
     * Alternar opciones de campo según el tipo
     */
    toggleFieldOptions(fieldType) {
        this.log('🔄 Cambiando opciones de campo:', fieldType);

        try {
            const optionsContainer = this.safeGetElement('fieldOptionsContainer');
            const requiredContainer = this.safeGetElement('fieldRequiredContainer');

            if (optionsContainer) {
                if (fieldType === 'select') {
                    optionsContainer.style.display = 'block';
                } else {
                    optionsContainer.style.display = 'none';
                    // Limpiar opciones si no es select
                    const optionsField = this.safeGetElement('fieldOptions');
                    if (optionsField) optionsField.value = '';
                }
            }

            // Algunos tipos no pueden ser requeridos (como checkbox)
            if (requiredContainer) {
                if (fieldType === 'checkbox') {
                    requiredContainer.style.display = 'none';
                    const requiredField = this.safeGetElement('fieldRequired');
                    if (requiredField) requiredField.checked = false;
                } else {
                    requiredContainer.style.display = 'block';
                }
            }

        } catch (error) {
            console.error('Error alternando opciones de campo:', error);
        }
    }

    /**
     * Resetear modal de campo
     */
    resetFieldModal() {
        this.log('🔄 Reseteando modal de campo');

        try {
            // Limpiar campos
            const fields = [
                'fieldName',
                'fieldDescription',
                'fieldOptions'
            ];

            fields.forEach(fieldId => {
                const field = this.safeGetElement(fieldId);
                if (field) field.value = '';
            });

            // Resetear tipo y requerido
            this.safeSetContent('fieldType', 'text', 'value');
            const requiredField = this.safeGetElement('fieldRequired');
            if (requiredField) requiredField.checked = false;

            // Limpiar estado de edición
            this.editingFieldId = null;

            // Resetear opciones de tipo
            this.toggleFieldOptions('text');

            // Limpiar clases de validación
            const form = this.safeGetElement('fieldForm');
            if (form) {
                form.classList.remove('was-validated');
            }

        } catch (error) {
            console.error('Error reseteando modal de campo:', error);
        }
    }

    // ==================== GESTIÓN DE ESTADO ====================

    /**
     * Mostrar modal de actualización de estado
     */
    showStatusUpdateModal(category) {
        this.logImportant('📊 Mostrando modal de estado para:', category.id);

        try {
            const currentStatus = category.status;
            const currentProgress = category.progress_percentage || 0;

            // Estados posibles
            const statuses = [
                { value: 'not_started', label: 'No iniciado', color: 'secondary' },
                { value: 'in_progress', label: 'En progreso', color: 'primary' },
                { value: 'completed', label: 'Completado', color: 'info' },
                { value: 'delivered', label: 'Entregado', color: 'success' }
            ];

            let statusOptions = statuses.map(status =>
                `<option value="${status.value}" ${status.value === currentStatus ? 'selected' : ''}>${status.label}</option>`
            ).join('');

            const modalHtml = `
                <div class="mb-3">
                    <label class="form-label fw-semibold">Estado actual</label>
                    <select class="form-select" id="newCategoryStatus">
                        ${statusOptions}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Progreso (%)</label>
                    <input type="range" class="form-range" id="newCategoryProgress" 
                           min="0" max="100" value="${currentProgress}"
                           oninput="document.getElementById('progressValue').textContent = this.value + '%'">
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">0%</small>
                        <span id="progressValue" class="fw-semibold">${currentProgress}%</span>
                        <small class="text-muted">100%</small>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notas del cambio</label>
                    <textarea class="form-control" id="statusNotes" rows="3" 
                              placeholder="Descripción del cambio de estado..."></textarea>
                </div>
            `;

            // Usar SweetAlert si está disponible
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: `Actualizar estado: ${category.name}`,
                    html: modalHtml,
                    showCancelButton: true,
                    confirmButtonText: 'Actualizar',
                    cancelButtonText: 'Cancelar',
                    preConfirm: () => {
                        const newStatus = document.getElementById('newCategoryStatus').value;
                        const newProgress = document.getElementById('newCategoryProgress').value;
                        const notes = document.getElementById('statusNotes').value;

                        return { status: newStatus, progress: newProgress, notes };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.updateCategoryStatus(category.id, result.value);
                    }
                });
            } else {
                // Fallback simple
                const newStatus = prompt(`Nuevo estado para ${category.name}:\n\nnot_started, in_progress, completed, delivered`, currentStatus);
                if (newStatus && newStatus !== currentStatus) {
                    this.updateCategoryStatus(category.id, { status: newStatus, progress: currentProgress, notes: '' });
                }
            }

        } catch (error) {
            this.handleError('Error mostrando modal de estado', error);
        }
    }

    /**
     * Actualizar estado de categoría
     */
    async updateCategoryStatus(categoryId, statusData) {
        try {
            const response = await this.apiCall(`/categories/${categoryId}/status`, {
                method: 'PUT',
                body: JSON.stringify({
                    status: statusData.status,
                    progress_percentage: parseInt(statusData.progress),
                    notes: statusData.notes
                })
            });

            if (response.success) {
                this.showNotification('Estado actualizado exitosamente', 'success');

                // Recargar datos
                await this.loadCategories(this.currentParentId);

                // Si estamos en vista de detalle, actualizar
                if (this.currentCategory && this.currentCategory.id == categoryId) {
                    await this.viewCategoryDetail(categoryId);
                }

            } else {
                throw new Error(response.message);
            }

        } catch (error) {
            this.handleError('Error actualizando estado', error);
        }
    }

    // ==================== OTROS MÉTODOS ====================

    /**
     * Cambio de pestaña
     */
    onTabChange(targetTab) {
        this.log('📑 Cambio de pestaña:', targetTab);

        try {
            // Lógica específica según la pestaña
            switch (targetTab) {
                case '#categories':
                    // Asegurar que estamos en vista de categorías
                    if (this.currentCategory) {
                        this.showCategoriesView();
                    }
                    break;

                case '#timeline':
                    // Cargar timeline si es necesario
                    this.loadProjectTimeline();
                    break;

                case '#documents':
                    // Cargar documentos si es necesario
                    this.loadProjectDocuments();
                    break;

                case '#settings':
                    // Cargar configuración si es necesario
                    this.loadProjectSettings();
                    break;
            }

        } catch (error) {
            console.error('Error en cambio de pestaña:', error);
        }
    }

    /**
     * Configurar auto-guardado
     */
    setupAutoSave() {
        this.log('💾 Auto-guardado configurado');

        try {
            // Auto-guardar campos de categoría cada 30 segundos
            setInterval(() => {
                if (this.currentCategory) {
                    this.autoSaveCategoryFields();
                }
            }, 30000);

        } catch (error) {
            console.error('Error configurando auto-guardado:', error);
        }
    }

    /**
     * Auto-guardar campos de categoría
     */
    async autoSaveCategoryFields() {
        try {
            const fieldsContainer = this.safeGetElement('categoryFields');
            if (!fieldsContainer || !this.currentCategory) return;

            const fields = fieldsContainer.querySelectorAll('[data-field-id]');
            const updates = [];

            fields.forEach(field => {
                const fieldId = field.getAttribute('data-field-id');
                let value = '';

                if (field.type === 'checkbox') {
                    value = field.checked ? '1' : '0';
                } else {
                    value = field.value;
                }

                updates.push({ field_id: fieldId, value: value });
            });

            if (updates.length > 0) {
                await this.apiCall(`/categories/${this.currentCategory.id}/field-values`, {
                    method: 'POST',
                    body: JSON.stringify({ updates })
                });

                this.log('💾 Auto-guardado de campos completado');
            }

        } catch (error) {
            console.error('Error en auto-guardado:', error);
        }
    }

    /**
     * Configurar auto-refresh
     */
    setupAutoRefresh() {
        // this.log('🔄 Auto-refresh configurado');

        // try {
        //     // Refrescar datos cada 5 minutos
        //     setInterval(() => {
        //         if (this.isInitialized && !document.hidden) {
        //             this.refreshProjectData();
        //         }
        //     }, this.config.refreshInterval);

        // } catch (error) {
        //     console.error('Error configurando auto-refresh:', error);
        // }
    }

    /**
     * Refrescar datos del proyecto
     */
    async refreshProjectData() {
        try {
            this.log('🔄 Refrescando datos del proyecto');

            // Recargar categorías sin mostrar loading
            const currentParentId = this.currentParentId;
            await this.loadCategories(currentParentId);

            // Actualizar progreso del proyecto
            const projectResponse = await this.apiCall(`/projects/${this.projectId}`);
            if (projectResponse.success) {
                this.project = projectResponse.data;
                this.updateProjectProgress();
            }

        } catch (error) {
            console.error('Error refrescando datos:', error);
        }
    }

    /**
     * Cargar timeline del proyecto
     */
    async loadProjectTimeline() {
        this.log('📅 Cargando timeline del proyecto');
        try {
            const response = await this.apiCall(`/projects/${this.projectId}/timeline`);
            if (response.success) {
                this.renderProjectTimeline(response.data);
            }
        } catch (error) {
            console.error('Error cargando timeline:', error);
        }
    }

    /**
     * Cargar documentos del proyecto
     */
    async loadProjectDocuments() {
        this.log('📁 Cargando documentos del proyecto');
        try {
            const response = await this.apiCall(`/projects/${this.projectId}/documents`);
            if (response.success) {
                this.renderProjectDocuments(response.data);
            }
        } catch (error) {
            console.error('Error cargando documentos:', error);
        }
    }

    /**
     * Cargar configuración del proyecto
     */
    async loadProjectSettings() {
        this.log('⚙️ Cargando configuración del proyecto');
        try {
            const response = await this.apiCall(`/projects/${this.projectId}/settings`);
            if (response.success) {
                this.renderProjectSettings(response.data);
            }
        } catch (error) {
            console.error('Error cargando configuración:', error);
        }
    }

    /**
     * Renderizar timeline del proyecto
     */
    renderProjectTimeline(timelineData) {
        const container = this.safeGetElement('projectTimeline');
        if (!container) return;

        if (!timelineData || timelineData.length === 0) {
            container.innerHTML = '<p class="text-secondary">No hay eventos en el timeline.</p>';
            return;
        }

        const timelineHtml = timelineData.map(event => `
            <div class="timeline-item mb-3">
                <div class="d-flex">
                    <div class="timeline-marker me-3">
                        <i class="fa-solid fa-circle text-primary"></i>
                    </div>
                    <div class="timeline-content">
                        <h6 class="mb-1">${this.escapeHtml(event.title)}</h6>
                        <p class="text-secondary small mb-1">${this.escapeHtml(event.description)}</p>
                        <small class="text-muted">${this.formatDate(event.created_at)}</small>
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = timelineHtml;
    }

    /**
     * Renderizar documentos del proyecto
     */
    renderProjectDocuments(documentsData) {
        const container = this.safeGetElement('projectDocuments');
        if (!container) return;

        if (!documentsData || documentsData.length === 0) {
            container.innerHTML = '<p class="text-secondary">No hay documentos disponibles.</p>';
            return;
        }

        const documentsHtml = documentsData.map(doc => `
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fa-solid fa-file text-primary me-2"></i>
                            <h6 class="card-title mb-0">${this.escapeHtml(doc.name)}</h6>
                        </div>
                        <p class="card-text text-secondary small">${this.escapeHtml(doc.description || 'Sin descripción')}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">${this.formatDate(doc.created_at)}</small>
                            <a href="${doc.file_path}" class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="fa-solid fa-download me-1"></i>Descargar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = `<div class="row g-3">${documentsHtml}</div>`;
    }

    /**
     * Renderizar configuración del proyecto
     */
    renderProjectSettings(settingsData) {
        const container = this.safeGetElement('projectSettings');
        if (!container) return;

        const settingsHtml = `
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Configuración General</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Visibilidad del Proyecto</label>
                                <select class="form-select" id="projectVisibility">
                                    <option value="private" ${settingsData.visibility === 'private' ? 'selected' : ''}>Privado</option>
                                    <option value="team" ${settingsData.visibility === 'team' ? 'selected' : ''}>Equipo</option>
                                    <option value="public" ${settingsData.visibility === 'public' ? 'selected' : ''}>Público</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="enableNotifications" ${settingsData.notifications_enabled ? 'checked' : ''}>
                                    <label class="form-check-label" for="enableNotifications">
                                        Habilitar notificaciones
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Miembros del Proyecto</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid">
                                <button class="btn btn-outline-primary" onclick="window.projectDetailManager.manageProjectMembers()">
                                    <i class="fa-solid fa-users me-2"></i>Gestionar Miembros
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        container.innerHTML = settingsHtml;
    }

    /**
     * Gestionar miembros del proyecto
     */
    manageProjectMembers() {
        this.logImportant('👥 Gestionando miembros del proyecto');
        // TODO: Implementar gestión de miembros
        this.showNotification('Funcionalidad de gestión de miembros próximamente', 'info');
    }

    /**
     * Eventos dinámicos de tarjetas de categoría
     */
    bindCategoryCardEvents() {
        // Los eventos ya están manejados por onclick en el HTML
        this.log('🔗 Eventos de tarjetas configurados');
    }

    /**
     * Manejar atajos de teclado
     */
    handleKeyboardShortcuts(e) {
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                const instance = bootstrap.Modal.getInstance(modal);
                if (instance) instance.hide();
            });
        }

        // Ctrl + S para guardar (si hay modal abierto)
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();

            const categoryModal = document.getElementById('categoryModal');
            const fieldModal = document.getElementById('fieldModal');

            if (categoryModal && categoryModal.classList.contains('show')) {
                this.saveCategory();
            } else if (fieldModal && fieldModal.classList.contains('show')) {
                this.saveField();
            }
        }
    }
    /**
    * Validar ID
    */
    isValidId(id) {
        return id && !isNaN(parseInt(id)) && parseInt(id) > 0;
    }

    /**
     * Manejar errores
     */
    handleError(message, error) {
        console.error('💥', message, error);
        this.showNotification(`${message}: ${error.message}`, 'error');
    }

    /**
     * Mostrar notificación
     */
    showNotification(message, type = 'info') {
        this.logImportant(`📢 [${type.toUpperCase()}]: ${message}`);

        if (typeof showCrudSuccess === 'function' && type === 'success') {
            showCrudSuccess(message);
        } else if (typeof showCrudError === 'function' && type === 'error') {
            showCrudError(message);
        } else if (typeof notyf !== 'undefined') {
            notyf[type](message);
        } else {
            const alertType = type === 'error' ? 'error' : type === 'success' ? 'success' : 'info';
            alert(`[${alertType.toUpperCase()}] ${message}`);
        }
    }

    /**
     * Llamada a la API
     */
    async apiCall(endpoint, options = {}) {
        const url = `${this.config.apiBaseUrl}${endpoint}`;

        this.log('🌐 API Call:', url);

        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };

        try {
            const response = await fetch(url, { ...defaultOptions, ...options });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            this.log('✅ API Response:', result);
            return result;
        } catch (error) {
            console.error('❌ API Error:', error);
            throw error;
        }
    }

    /**
     * Formatear fecha
     */
    formatDate(dateString) {
        if (!dateString) return null;

        try {
            // Si viene en formato YYYY-MM-DD, parsear manualmente para evitar shift por timezone
            if (/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
                const [y, m, d] = dateString.split('-').map(n => parseInt(n, 10));
                const dt = new Date(y, m - 1, d); // Fecha local sin aplicar UTC->local
                return dt.toLocaleDateString('es-ES', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            }
            // Otros formatos: fallback normal
            const dt = new Date(dateString);
            return dt.toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        } catch (error) {
            return dateString;
        }
    }

    /**
     * Escapar HTML
     */
    escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    /**
     * Obtener badge de estado
     */
    getStatusBadge(status) {
        const badges = {
            'not_started': { class: 'text-bg-secondary', text: 'No iniciado', icon: 'fa-circle' },
            'in_progress': { class: 'text-bg-primary', text: 'En progreso', icon: 'fa-play' },
            'completed': { class: 'text-bg-info', text: 'Completado', icon: 'fa-check' },
            'delivered': { class: 'text-bg-success', text: 'Entregado', icon: 'fa-check-double' }
        };

        const badge = badges[status] || badges['not_started'];
        return `<span class="badge ${badge.class}">
            <i class="fa-solid ${badge.icon} me-1"></i>${badge.text}
        </span>`;
    }

    /**
     * Obtener badge de prioridad
     */
    getPriorityBadge(priority) {
        const badges = {
            'low': { class: 'text-bg-light text-dark', text: 'Baja' },
            'medium': { class: 'text-bg-warning', text: 'Media' },
            'high': { class: 'text-bg-danger', text: 'Alta' },
        };

        const badge = badges[priority] || badges['medium'];
        return `<span class="badge ${badge.class}">${badge.text}</span>`;
    }

    /**
     * Obtener HTML del semáforo
     */
    getTrafficLightHtml(category) {
        // Lógica del semáforo basada en fechas de entrega
        if (!category.delivery_date) {
            return '<i class="fa-solid fa-circle text-secondary" title="Sin fecha de entrega"></i>';
        }

        const now = new Date();
        const deliveryDate = new Date(category.delivery_date);
        const daysRemaining = Math.ceil((deliveryDate - now) / (1000 * 60 * 60 * 24));

        if (daysRemaining < 0) {
            return '<i class="fa-solid fa-circle text-danger" title="Vencido"></i>';
        } else if (daysRemaining <= 3) {
            return '<i class="fa-solid fa-circle text-warning" title="Próximo a vencer"></i>';
        } else {
            return '<i class="fa-solid fa-circle text-success" title="En tiempo"></i>';
        }
    }

    /**
     * Actualizar breadcrumb
     */
    updateBreadcrumb() {
        const breadcrumb = this.safeGetElement('categoryBreadcrumb');
        if (!breadcrumb || !this.project) return;

        let breadcrumbHtml = `
            <li class="breadcrumb-item"><a href="projects.php">Proyectos</a></li>
            <li class="breadcrumb-item"><a href="#" onclick="window.projectDetailManager.goToProjectCategories()">${this.project.name}</a></li>
        `;

        this.categoryPath.forEach((category, index) => {
            if (index === this.categoryPath.length - 1) {
                breadcrumbHtml += `<li class="breadcrumb-item active">${category.name}</li>`;
            } else {
                breadcrumbHtml += `<li class="breadcrumb-item"><a href="#" onclick="window.projectDetailManager.navigateToCategory(${category.id})">${category.name}</a></li>`;
            }
        });

        if (this.currentCategory && this.currentCategory.id) {
            breadcrumbHtml += `<li class="breadcrumb-item active">${this.currentCategory.name}</li>`;
        }

        breadcrumb.innerHTML = breadcrumbHtml;
    }

    /**
     * Actualizar contador de categorías
     */
    updateCategoriesCount() {
        this.safeSetContent('categoriesCountBadge', this.categories.length);
    }

}

/**
 * ==================== INICIALIZACIÓN ROBUSTA ====================
 */

window.projectDetailManager = null;

async function initializeProjectDetailManager() {
    if (window.projectDetailManager && window.projectDetailManager.isInitialized) {
        return;
    }

    try {
        if (!window.projectDetailManager) {
            window.projectDetailManager = new ProjectDetailManager();
        }

        await window.projectDetailManager.initialize();
        console.log('✅ ProjectDetailManager inicializado exitosamente');

    } catch (error) {
        console.error('💥 Error inicializando ProjectDetailManager:', error);

        setTimeout(() => {
            initializeProjectDetailManager();
        }, 1000);
    }
}

// Inicialización múltiple
if (document.readyState !== 'loading') {
    setTimeout(initializeProjectDetailManager, 50);
} else {
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(initializeProjectDetailManager, 100);
    });
}

window.addEventListener('load', () => {
    setTimeout(() => {
        if (!window.projectDetailManager || !window.projectDetailManager.isInitialized) {
            initializeProjectDetailManager();
        }
    }, 200);
});

setTimeout(() => {
    if (!window.projectDetailManager || !window.projectDetailManager.isInitialized) {
        initializeProjectDetailManager();
    }
}, 2000);

window.initProjectDetail = initializeProjectDetailManager;