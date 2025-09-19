// Main Application JavaScript
class RustShop {
    constructor() {
        this.currentUser = null;
        this.cart = JSON.parse(localStorage.getItem('cart')) || [];
        this.items = [];
        this.currentPage = 1;
        this.itemsPerPage = 12;
        this.currentCategory = 'all';
        this.searchQuery = '';
        this.sortBy = 'popular';
        
        this.init();
    }

    init() {
        this.loadItems();
        this.updateCartCount();
        this.setupEventListeners();
        this.checkUserLogin();
        this.loadServerInfo();
    }

    setupEventListeners() {
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.searchQuery = e.target.value;
                this.filterItems();
            });
        }

        // Category filter
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', (e) => {
                this.currentCategory = e.target.value;
                this.filterItems();
            });
        }

        // Sort functionality
        const sortSelect = document.getElementById('sortSelect');
        if (sortSelect) {
            sortSelect.addEventListener('change', (e) => {
                this.sortBy = e.target.value;
                this.sortItems();
            });
        }

        // Category tabs
        const categoryTabs = document.querySelectorAll('.category-tab');
        categoryTabs.forEach(tab => {
            tab.addEventListener('click', (e) => {
                // Remove active class from all tabs
                categoryTabs.forEach(t => t.classList.remove('active'));
                // Add active class to clicked tab
                e.target.classList.add('active');
                
                this.currentCategory = e.target.dataset.category;
                this.filterItems();
            });
        });

        // Modal close on outside click
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeAllModals();
            }
        });
    }

    async loadItems() {
        try {
            // Show loading
            const loading = document.getElementById('loading');
            if (loading) loading.style.display = 'flex';

            // Simulate API call - replace with real API
            await this.simulateDelay(1000);
            
            // Load sample items
            this.items = this.getSampleItems();
            
            this.displayItems();
            this.updatePagination();
            
            // Hide loading
            if (loading) loading.style.display = 'none';
        } catch (error) {
            console.error('Error loading items:', error);
            this.showError('Ошибка загрузки товаров');
        }
    }

    getSampleItems() {
        return [
            {
                id: 1,
                name: 'AK-47',
                category: 'weapons',
                price: 1500,
                oldPrice: 2000,
                image: 'https://via.placeholder.com/300x200/2c3e50/ffffff?text=AK-47',
                description: 'Автомат Калашникова - мощное оружие для PvP',
                features: ['Высокий урон', 'Средняя точность', 'Быстрая стрельба'],
                popular: true,
                badge: 'Хит продаж'
            },
            {
                id: 2,
                name: 'VIP Статус',
                category: 'vip',
                price: 500,
                oldPrice: null,
                image: 'https://via.placeholder.com/300x200/27ae60/ffffff?text=VIP',
                description: 'VIP статус с дополнительными привилегиями',
                features: ['Приоритет в очереди', 'Дополнительные команды', 'Скидки в магазине'],
                popular: true,
                badge: 'Популярно'
            },
            {
                id: 3,
                name: 'Стартовый кит',
                category: 'kits',
                price: 300,
                oldPrice: 400,
                image: 'https://via.placeholder.com/300x200/f39c12/ffffff?text=Starter+Kit',
                description: 'Набор для новичков с базовыми предметами',
                features: ['Топор', 'Камень', 'Дерево', 'Еда'],
                popular: false,
                badge: null
            },
            {
                id: 4,
                name: 'Металлическая броня',
                category: 'building',
                price: 800,
                oldPrice: null,
                image: 'https://via.placeholder.com/300x200/8e44ad/ffffff?text=Armor',
                description: 'Полный комплект металлической брони',
                features: ['Высокая защита', 'Прочность', 'Стильный вид'],
                popular: false,
                badge: null
            },
            {
                id: 5,
                name: 'C4',
                category: 'weapons',
                price: 2500,
                oldPrice: 3000,
                image: 'https://via.placeholder.com/300x200/e74c3c/ffffff?text=C4',
                description: 'Взрывчатка для разрушения баз',
                features: ['Мощный взрыв', 'Разрушает стены', 'Ограниченное количество'],
                popular: true,
                badge: 'Ограничено'
            },
            {
                id: 6,
                name: 'VIP+ Статус',
                category: 'vip',
                price: 1000,
                oldPrice: 1200,
                image: 'https://via.placeholder.com/300x200/27ae60/ffffff?text=VIP%2B',
                description: 'Расширенный VIP статус с дополнительными возможностями',
                features: ['Все возможности VIP', 'Эксклюзивные команды', 'Приоритетная поддержка'],
                popular: false,
                badge: 'Новинка'
            }
        ];
    }

    filterItems() {
        let filteredItems = this.items;

        // Filter by category
        if (this.currentCategory !== 'all') {
            filteredItems = filteredItems.filter(item => item.category === this.currentCategory);
        }

        // Filter by search query
        if (this.searchQuery) {
            const query = this.searchQuery.toLowerCase();
            filteredItems = filteredItems.filter(item => 
                item.name.toLowerCase().includes(query) ||
                item.description.toLowerCase().includes(query)
            );
        }

        this.filteredItems = filteredItems;
        this.currentPage = 1;
        this.displayItems();
        this.updatePagination();
    }

    sortItems() {
        if (!this.filteredItems) return;

        switch (this.sortBy) {
            case 'price-low':
                this.filteredItems.sort((a, b) => a.price - b.price);
                break;
            case 'price-high':
                this.filteredItems.sort((a, b) => b.price - a.price);
                break;
            case 'newest':
                this.filteredItems.sort((a, b) => b.id - a.id);
                break;
            case 'popular':
            default:
                this.filteredItems.sort((a, b) => {
                    if (a.popular && !b.popular) return -1;
                    if (!a.popular && b.popular) return 1;
                    return 0;
                });
                break;
        }

        this.displayItems();
    }

    displayItems() {
        const itemsGrid = document.getElementById('itemsGrid');
        const noItems = document.getElementById('noItems');
        
        if (!itemsGrid) return;

        const items = this.filteredItems || this.items;
        const startIndex = (this.currentPage - 1) * this.itemsPerPage;
        const endIndex = startIndex + this.itemsPerPage;
        const pageItems = items.slice(startIndex, endIndex);

        if (pageItems.length === 0) {
            itemsGrid.innerHTML = '';
            if (noItems) noItems.style.display = 'block';
            return;
        }

        if (noItems) noItems.style.display = 'none';

        itemsGrid.innerHTML = pageItems.map(item => this.createItemCard(item)).join('');
    }

    createItemCard(item) {
        const discount = item.oldPrice ? Math.round((1 - item.price / item.oldPrice) * 100) : 0;
        
        return `
            <div class="item-card" onclick="app.showItemModal(${item.id})">
                <div class="item-image">
                    <img src="${item.image}" alt="${item.name}" loading="lazy">
                    ${item.badge ? `<div class="item-badge">${item.badge}</div>` : ''}
                </div>
                <div class="item-content">
                    <h3 class="item-name">${item.name}</h3>
                    <p class="item-description">${item.description}</p>
                    <div class="item-price">
                        <span class="price">${item.price} ₽</span>
                        ${item.oldPrice ? `<span class="old-price">${item.oldPrice} ₽</span>` : ''}
                    </div>
                    <div class="item-actions">
                        <button class="btn btn-primary btn-small" onclick="event.stopPropagation(); app.addToCart(${item.id})">
                            <i class="fas fa-shopping-cart"></i>
                            В корзину
                        </button>
                        <button class="btn btn-secondary btn-small" onclick="event.stopPropagation(); app.buyNow(${item.id})">
                            <i class="fas fa-bolt"></i>
                            Купить
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    showItemModal(itemId) {
        const item = this.items.find(i => i.id === itemId);
        if (!item) return;

        const modal = document.getElementById('itemModal');
        if (!modal) return;

        // Update modal content
        document.getElementById('modalItemName').textContent = item.name;
        document.getElementById('modalItemImage').src = item.image;
        document.getElementById('modalItemPrice').textContent = `${item.price} ₽`;
        document.getElementById('modalItemDescription').textContent = item.description;
        
        const oldPrice = document.getElementById('modalItemOldPrice');
        if (item.oldPrice) {
            oldPrice.textContent = `${item.oldPrice} ₽`;
            oldPrice.style.display = 'inline';
        } else {
            oldPrice.style.display = 'none';
        }

        // Features
        const features = document.getElementById('modalItemFeatures');
        if (features) {
            features.innerHTML = item.features.map(feature => 
                `<div class="feature-item"><i class="fas fa-check"></i> ${feature}</div>`
            ).join('');
        }

        // Reset quantity
        document.getElementById('itemQuantity').value = 1;

        // Store current item for cart operations
        this.currentModalItem = item;

        modal.style.display = 'block';
    }

    closeItemModal() {
        const modal = document.getElementById('itemModal');
        if (modal) modal.style.display = 'none';
    }

    addToCart(itemId, quantity = 1) {
        const item = this.items.find(i => i.id === itemId);
        if (!item) return;

        const existingItem = this.cart.find(cartItem => cartItem.id === itemId);
        
        if (existingItem) {
            existingItem.quantity += quantity;
        } else {
            this.cart.push({
                ...item,
                quantity: quantity
            });
        }

        this.saveCart();
        this.updateCartCount();
        this.showNotification(`${item.name} добавлен в корзину`);
    }

    addToCartFromModal() {
        const quantity = parseInt(document.getElementById('itemQuantity').value) || 1;
        if (this.currentModalItem) {
            this.addToCart(this.currentModalItem.id, quantity);
            this.closeItemModal();
        }
    }

    removeFromCart(itemId) {
        this.cart = this.cart.filter(item => item.id !== itemId);
        this.saveCart();
        this.updateCartCount();
        this.updateCartDisplay();
    }

    updateCartQuantity(itemId, quantity) {
        const item = this.cart.find(cartItem => cartItem.id === itemId);
        if (item) {
            if (quantity <= 0) {
                this.removeFromCart(itemId);
            } else {
                item.quantity = quantity;
                this.saveCart();
                this.updateCartDisplay();
            }
        }
    }

    saveCart() {
        localStorage.setItem('cart', JSON.stringify(this.cart));
    }

    updateCartCount() {
        const cartCount = document.getElementById('cartCount');
        if (cartCount) {
            const totalItems = this.cart.reduce((sum, item) => sum + item.quantity, 0);
            cartCount.textContent = totalItems;
        }
    }

    updateCartDisplay() {
        const cartItems = document.getElementById('cartItems');
        const cartTotal = document.getElementById('cartTotal');
        
        if (!cartItems) return;

        if (this.cart.length === 0) {
            cartItems.innerHTML = '<p style="text-align: center; color: #666;">Корзина пуста</p>';
            if (cartTotal) cartTotal.textContent = '0 ₽';
            return;
        }

        cartItems.innerHTML = this.cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-image">
                    <img src="${item.image}" alt="${item.name}">
                </div>
                <div class="cart-item-info">
                    <div class="cart-item-name">${item.name}</div>
                    <div class="cart-item-price">${item.price} ₽ × ${item.quantity}</div>
                </div>
                <button class="cart-item-remove" onclick="app.removeFromCart(${item.id})">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `).join('');

        const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        if (cartTotal) cartTotal.textContent = `${total} ₽`;
    }

    openCart() {
        const modal = document.getElementById('cartModal');
        if (modal) {
            this.updateCartDisplay();
            modal.style.display = 'block';
        }
    }

    closeCart() {
        const modal = document.getElementById('cartModal');
        if (modal) modal.style.display = 'none';
    }

    checkout() {
        if (this.cart.length === 0) {
            this.showNotification('Корзина пуста', 'error');
            return;
        }

        if (!this.currentUser) {
            this.showLoginModal();
            return;
        }

        // Redirect to checkout page or process payment
        this.processCheckout();
    }

    processCheckout() {
        const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        // Simulate payment processing
        this.showNotification('Обработка платежа...', 'info');
        
        setTimeout(() => {
            // Clear cart after successful payment
            this.cart = [];
            this.saveCart();
            this.updateCartCount();
            this.closeCart();
            this.showNotification('Заказ успешно оформлен!', 'success');
        }, 2000);
    }

    buyNow(itemId) {
        const item = this.items.find(i => i.id === itemId);
        if (!item) return;

        if (!this.currentUser) {
            this.showLoginModal();
            return;
        }

        // Add to cart and checkout immediately
        this.cart = [{ ...item, quantity: 1 }];
        this.saveCart();
        this.updateCartCount();
        this.checkout();
    }

    showLoginModal() {
        const modal = document.getElementById('loginModal');
        if (modal) modal.style.display = 'block';
    }

    closeLogin() {
        const modal = document.getElementById('loginModal');
        if (modal) modal.style.display = 'none';
    }

    loginWithSteam() {
        // Simulate Steam login
        this.showNotification('Перенаправление на Steam...', 'info');
        
        setTimeout(() => {
            this.currentUser = {
                id: '76561198000000000',
                name: 'TestUser',
                avatar: 'https://via.placeholder.com/64x64/2c3e50/ffffff?text=U'
            };
            this.closeLogin();
            this.showNotification('Успешный вход в систему!', 'success');
            this.updateUserInterface();
        }, 1500);
    }

    checkUserLogin() {
        // Check if user is logged in (from localStorage or API)
        const savedUser = localStorage.getItem('currentUser');
        if (savedUser) {
            this.currentUser = JSON.parse(savedUser);
            this.updateUserInterface();
        }
    }

    updateUserInterface() {
        const userMenu = document.querySelector('.user-menu');
        if (userMenu && this.currentUser) {
            userMenu.innerHTML = `
                <div class="user-info">
                    <img src="${this.currentUser.avatar}" alt="${this.currentUser.name}" class="user-avatar">
                    <span>${this.currentUser.name}</span>
                    <button class="btn btn-secondary btn-small" onclick="app.logout()">Выйти</button>
                </div>
            `;
        }
    }

    logout() {
        this.currentUser = null;
        localStorage.removeItem('currentUser');
        this.updateUserInterface();
        this.showNotification('Вы вышли из системы', 'info');
    }

    updatePagination() {
        const pagination = document.getElementById('pagination');
        if (!pagination) return;

        const items = this.filteredItems || this.items;
        const totalPages = Math.ceil(items.length / this.itemsPerPage);
        
        if (totalPages <= 1) {
            pagination.innerHTML = '';
            return;
        }

        let paginationHTML = '';
        
        // Previous button
        paginationHTML += `
            <button ${this.currentPage === 1 ? 'disabled' : ''} onclick="app.goToPage(${this.currentPage - 1})">
                <i class="fas fa-chevron-left"></i>
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= this.currentPage - 2 && i <= this.currentPage + 2)) {
                paginationHTML += `
                    <button class="${i === this.currentPage ? 'active' : ''}" onclick="app.goToPage(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === this.currentPage - 3 || i === this.currentPage + 3) {
                paginationHTML += '<span>...</span>';
            }
        }

        // Next button
        paginationHTML += `
            <button ${this.currentPage === totalPages ? 'disabled' : ''} onclick="app.goToPage(${this.currentPage + 1})">
                <i class="fas fa-chevron-right"></i>
            </button>
        `;

        pagination.innerHTML = paginationHTML;
    }

    goToPage(page) {
        const items = this.filteredItems || this.items;
        const totalPages = Math.ceil(items.length / this.itemsPerPage);
        
        if (page >= 1 && page <= totalPages) {
            this.currentPage = page;
            this.displayItems();
            this.updatePagination();
            
            // Scroll to top of items
            const itemsContainer = document.querySelector('.items-container');
            if (itemsContainer) {
                itemsContainer.scrollIntoView({ behavior: 'smooth' });
            }
        }
    }

    async loadServerInfo() {
        try {
            // Simulate API call to get server info
            await this.simulateDelay(500);
            
            // Update server online count
            const serverOnline = document.getElementById('serverOnline');
            if (serverOnline) {
                serverOnline.textContent = '86/110';
            }
        } catch (error) {
            console.error('Error loading server info:', error);
        }
    }

    connectToServer() {
        this.showNotification('Подключение к серверу...', 'info');
        // In real implementation, this would open Rust with connect command
    }

    copyServerIP() {
        const serverIP = '127.0.0.1:28015';
        navigator.clipboard.writeText(serverIP).then(() => {
            this.showNotification('IP сервера скопирован!', 'success');
        });
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : 'info'}"></i>
            <span>${message}</span>
        `;

        // Add to page
        document.body.appendChild(notification);

        // Show notification
        setTimeout(() => notification.classList.add('show'), 100);

        // Hide notification
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    closeAllModals() {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => modal.style.display = 'none');
    }

    simulateDelay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}

// Global functions for HTML onclick handlers
function openCart() {
    app.openCart();
}

function closeCart() {
    app.closeCart();
}

function closeLogin() {
    app.closeLogin();
}

function closeItemModal() {
    app.closeItemModal();
}

function loginWithSteam() {
    app.loginWithSteam();
}

function connectToServer() {
    app.connectToServer();
}

function copyServerIP() {
    app.copyServerIP();
}

function increaseQuantity() {
    const input = document.getElementById('itemQuantity');
    if (input) {
        input.value = parseInt(input.value) + 1;
    }
}

function decreaseQuantity() {
    const input = document.getElementById('itemQuantity');
    if (input && parseInt(input.value) > 1) {
        input.value = parseInt(input.value) - 1;
    }
}

function checkout() {
    app.checkout();
}

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.app = new RustShop();
});
