  window.notyf = new Notyf({
            duration: 3000,
            position: {
                x: 'center',
                y: 'top',
            },
            types: [
                {
                    type: 'success',
                    background: '#28a745',
                    icon: {
                        className: 'fa-solid fa-check-circle',
                        tagName: 'i',
                        color: 'white'
                    }
                },
                {
                    type: 'error',
                    background: '#dc3545',
                    icon: {
                        className: 'fa-solid fa-times-circle',
                        tagName: 'i',
                        color: 'white'
                    }
                }
            ],
            dismissible: true
        });

        // Funciones globales simplificadas para operaciones CRUD
        window.showCrudSuccess = function(message) {
            notyf.success(message);
        };

        window.showCrudError = function(message) {
            notyf.error(message);
        };