// Ana JavaScript dosyası

document.addEventListener('DOMContentLoaded', function() {
    // Alert'leri otomatik kapat
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
    
    // Form validasyonu
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let hasError = false;
            
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    hasError = true;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (hasError) {
                e.preventDefault();
                showAlert('Lütfen tüm zorunlu alanları doldurun.', 'danger');
            }
        });
    });
    
    // Navbar aktif link
    const currentLocation = location.pathname;
    const menuItems = document.querySelectorAll('.navbar-nav .nav-link');
    
    menuItems.forEach(function(item) {
        if (item.getAttribute('href') && currentLocation.includes(item.getAttribute('href'))) {
            item.classList.add('active');
        }
    });
    
    // Bilet miktarı değişikliği
    const biletMiktarInput = document.getElementById('bilet_miktari');
    const toplamTutarSpan = document.getElementById('toplam_tutar');
    
    if (biletMiktarInput && toplamTutarSpan) {
        const biletUcreti = parseFloat(biletMiktarInput.dataset.ucret) || 0;
        
        biletMiktarInput.addEventListener('input', function() {
            const miktar = parseInt(this.value) || 0;
            const toplam = miktar * biletUcreti;
            toplamTutarSpan.textContent = toplam.toFixed(2);
        });
    }
    
    // Etkinlik filtreleme
    const etkinlikFilter = document.getElementById('etkinlik_filter');
    if (etkinlikFilter) {
        etkinlikFilter.addEventListener('change', function() {
            const selectedValue = this.value.toLowerCase();
            const etkinlikCards = document.querySelectorAll('.etkinlik-card');
            
            etkinlikCards.forEach(function(card) {
                const etkinlikTuru = card.dataset.tur.toLowerCase();
                
                if (selectedValue === '' || etkinlikTuru.includes(selectedValue)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Tarih formatı
    const dateInputs = document.querySelectorAll('input[type="datetime-local"]');
    dateInputs.forEach(function(input) {
        // Minimum tarihi bugün olarak ayarla
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        
        input.min = `${year}-${month}-${day}T${hours}:${minutes}`;
    });
});

// Alert gösterme fonksiyonu
function showAlert(message, type = 'info') {
    const alertContainer = document.querySelector('.container');
    if (alertContainer) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        alertContainer.insertBefore(alertDiv, alertContainer.firstChild);
        
        // 5 saniye sonra otomatik kapat
        setTimeout(function() {
            if (alertDiv) {
                const bsAlert = new bootstrap.Alert(alertDiv);
                bsAlert.close();
            }
        }, 5000);
    }
}

// Onay diyalogu
function confirmDelete(message = 'Bu işlemi gerçekleştirmek istediğinizden emin misiniz?') {
    return confirm(message);
}

// Sayfa yükleme animasyonu
function showLoading() {
    const loadingDiv = document.createElement('div');
    loadingDiv.id = 'loading';
    loadingDiv.innerHTML = `
        <div class="d-flex justify-content-center align-items-center" style="height: 100vh;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
        </div>
    `;
    document.body.appendChild(loadingDiv);
}

function hideLoading() {
    const loadingDiv = document.getElementById('loading');
    if (loadingDiv) {
        loadingDiv.remove();
    }
}

// Telefon numarası formatı
function formatPhone(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length >= 10) {
        value = value.substring(0, 11);
        if (value.startsWith('0')) {
            value = value.substring(0, 11);
            value = value.replace(/(\d{4})(\d{3})(\d{2})(\d{2})/, '$1 $2 $3 $4');
        }
    }
    input.value = value;
}

// Para formatı
function formatCurrency(amount) {
    return new Intl.NumberFormat('tr-TR', {
        style: 'currency',
        currency: 'TRY'
    }).format(amount);
}

// Tarih formatı
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('tr-TR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Sponsor ile ilgili JavaScript fonksiyonları - Mevcut script.js dosyasının sonuna eklenecek

document.addEventListener('DOMContentLoaded', function() {
    // Sponsor arama fonksiyonu
    const sponsorSearchInput = document.getElementById('sponsor_search');
    if (sponsorSearchInput) {
        sponsorSearchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const sponsorRows = document.querySelectorAll('.sponsor-row');
            
            sponsorRows.forEach(function(row) {
                const sponsorName = row.querySelector('.sponsor-name').textContent.toLowerCase();
                const sponsorType = row.querySelector('.sponsor-type').textContent.toLowerCase();
                
                if (sponsorName.includes(searchTerm) || sponsorType.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
    
    // Sponsor türü filtresi
    const sponsorTypeFilter = document.getElementById('sponsor_type_filter');
    if (sponsorTypeFilter) {
        sponsorTypeFilter.addEventListener('change', function() {
            const selectedType = this.value.toLowerCase();
            const sponsorCards = document.querySelectorAll('.sponsor-card');
            
            sponsorCards.forEach(function(card) {
                const cardType = card.querySelector('.sponsor-type').textContent.toLowerCase();
                
                if (selectedType === '' || cardType.includes(selectedType)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Sponsor silme onayı
    const deleteSponsorButtons = document.querySelectorAll('.delete-sponsor');
    deleteSponsorButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const sponsorName = this.dataset.sponsorName;
            const confirmMessage = `"${sponsorName}" isimli sponsoru silmek istediğinizden emin misiniz?\nBu işlem geri alınamaz ve sponsor tüm etkinliklerden kaldırılacaktır.`;
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
            }
        });
    });
    
    // Sponsor ekleme/düzenleme form validasyonu
    const sponsorForm = document.getElementById('sponsor_form');
    if (sponsorForm) {
        sponsorForm.addEventListener('submit', function(e) {
            const sponsorName = document.getElementById('sponsor_adi');
            const sponsorType = document.getElementById('sponsor_turu');
            
            let hasError = false;
            
            // Sponsor adı kontrolü
            if (!sponsorName.value.trim()) {
                sponsorName.classList.add('is-invalid');
                hasError = true;
            } else {
                sponsorName.classList.remove('is-invalid');
            }
            
            // Sponsor türü kontrolü
            if (!sponsorType.value.trim()) {
                sponsorType.classList.add('is-invalid');
                hasError = true;
            } else {
                sponsorType.classList.remove('is-invalid');
            }
            
            if (hasError) {
                e.preventDefault();
                showAlert('Lütfen zorunlu alanları doldurun.', 'danger');
            }
        });
    }
    
    // Etkinlik-sponsor ilişkilendirme
    const etkinlikSponsorSelect = document.getElementById('etkinlik_sponsoru_select');
    if (etkinlikSponsorSelect) {
        // Çoklu seçim için checkbox mantığı
        const checkboxes = etkinlikSponsorSelect.querySelectorAll('input[type="checkbox"]');
        
        checkboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', function() {
                updateSelectedSponsors();
            });
        });
        
        function updateSelectedSponsors() {
            const selectedSponsors = [];
            const checkedBoxes = etkinlikSponsorSelect.querySelectorAll('input[type="checkbox"]:checked');
            
            checkedBoxes.forEach(function(checkbox) {
                selectedSponsors.push({
                    id: checkbox.value,
                    name: checkbox.dataset.sponsorName
                });
            });
            
            // Seçili sponsorları göster
            const selectedDisplay = document.getElementById('selected_sponsors_display');
            if (selectedDisplay) {
                if (selectedSponsors.length > 0) {
                    let html = '<div class="selected-sponsors"><h6>Seçili Sponsorlar:</h6>';
                    selectedSponsors.forEach(function(sponsor) {
                        html += `<span class="badge bg-primary me-2 mb-2">${sponsor.name}</span>`;
                    });
                    html += '</div>';
                    selectedDisplay.innerHTML = html;
                } else {
                    selectedDisplay.innerHTML = '<p class="text-muted">Henüz sponsor seçilmedi</p>';
                }
            }
        }
    }
    
    // Sponsor kart animasyonları
    const sponsorCards = document.querySelectorAll('.sponsor-card');
    sponsorCards.forEach(function(card, index) {
        // Sayfa yüklendiğinde animasyon
        card.style.animationDelay = (index * 0.1) + 's';
        
        // Hover efektleri
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.02)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });
});

// Sponsor yönetimi fonksiyonları
function addSponsorToEvent(etkinlikId, sponsorId) {
    if (!etkinlikId || !sponsorId) {
        showAlert('Geçersiz etkinlik veya sponsor ID\'si', 'danger');
        return;
    }
    
    // AJAX ile sponsor ekleme
    const formData = new FormData();
    formData.append('action', 'add_sponsor');
    formData.append('etkinlik_id', etkinlikId);
    formData.append('sponsor_id', sponsorId);
    
    fetch('sponsor-islemleri.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Sponsor başarıyla eklendi!', 'success');
            // Sayfayı yenile veya dinamik güncelleme yap
            location.reload();
        } else {
            showAlert(data.message || 'Sponsor eklenirken hata oluştu', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu', 'danger');
    });
}

function removeSponsorFromEvent(etkinlikId, sponsorId) {
    if (!confirm('Bu sponsoru etkinlikten kaldırmak istediğinizden emin misiniz?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'remove_sponsor');
    formData.append('etkinlik_id', etkinlikId);
    formData.append('sponsor_id', sponsorId);
    
    fetch('sponsor-islemleri.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Sponsor başarıyla kaldırıldı!', 'success');
            location.reload();
        } else {
            showAlert(data.message || 'Sponsor kaldırılırken hata oluştu', 'danger');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Bir hata oluştu', 'danger');
    });
}

// Sponsor arama ve filtreleme
function filterSponsors() {
    const searchInput = document.getElementById('sponsor_search');
    const typeFilter = document.getElementById('sponsor_type_filter');
    const sponsorCards = document.querySelectorAll('.sponsor-card');
    
    const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
    const selectedType = typeFilter ? typeFilter.value.toLowerCase() : '';
    
    sponsorCards.forEach(function(card) {
        const sponsorName = card.querySelector('.sponsor-name').textContent.toLowerCase();
        const sponsorType = card.querySelector('.sponsor-type').textContent.toLowerCase();
        
        const matchesSearch = searchTerm === '' || sponsorName.includes(searchTerm);
        const matchesType = selectedType === '' || sponsorType.includes(selectedType);
        
        if (matchesSearch && matchesType) {
            card.style.display = 'block';
            card.style.animation = 'sponsorSlideIn 0.3s ease-out';
        } else {
            card.style.display = 'none';
        }
    });
}

// Sponsor istatistikleri güncelleme
function updateSponsorStats() {
    fetch('sponsor-islemleri.php?action=get_stats')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Toplam sponsor sayısı
            const totalSponsorsElement = document.getElementById('total_sponsors');
            if (totalSponsorsElement) {
                totalSponsorsElement.textContent = data.stats.total_sponsors;
            }
            
            // Aktif sponsorlu etkinlik sayısı
            const sponsoredEventsElement = document.getElementById('sponsored_events');
            if (sponsoredEventsElement) {
                sponsoredEventsElement.textContent = data.stats.sponsored_events;
            }
            
            // En popüler sponsor türü
            const popularTypeElement = document.getElementById('popular_sponsor_type');
            if (popularTypeElement) {
                popularTypeElement.textContent = data.stats.popular_type;
            }
        }
    })
    .catch(error => {
        console.error('Stats update error:', error);
    });
}

// Sponsor verilerini dışa aktarma
function exportSponsors() {
    const exportButton = document.getElementById('export_sponsors');
    if (exportButton) {
        exportButton.disabled = true;
        exportButton.innerHTML = '<span class="loading"></span> Dışa aktarılıyor...';
        
        // CSV formatında sponsor verilerini indir
        window.location.href = 'sponsor-islemleri.php?action=export_csv';
        
        setTimeout(function() {
            exportButton.disabled = false;
            exportButton.innerHTML = '<i class="fas fa-download"></i> Dışa Aktar';
        }, 2000);
    }
}

// Sponsor logo yükleme önizlemesi
function previewSponsorLogo(input) {
    const preview = document.getElementById('logo_preview');
    
    if (input.files && input.files[0] && preview) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = `
                <img src="${e.target.result}" alt="Logo Önizleme" 
                     style="max-width: 200px; max-height: 100px; border-radius: 0.5rem;">
            `;
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Sayfa yüklendiğinde sponsor istatistiklerini güncelle
document.addEventListener('DOMContentLoaded', function() {
    // Admin sayfasındaysak istatistikleri güncelle
    if (document.querySelector('.admin-panel')) {
        updateSponsorStats();
    }
});