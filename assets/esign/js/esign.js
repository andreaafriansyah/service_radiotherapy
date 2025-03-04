var Esign = {
    Init: function() {
        Esign.InitModal();
        Esign.EventList();
        Esign.InitTable(); 
        Esign.UpdateNotificationCount();
        
        // Update notifikasi dan load data jika user klik tombol
        $(document).on('click', '.esign-notification', function() {
            Esign.UpdateNotificationCount();
            if ($('#esign').is(':visible')) {
                Esign.LoadData();
            }
        });
        
        console.log('Esign: Successfully Initialized');
    },

    InitModal: function() {
        const Modal = `
            <div id="esign" class="modal esign">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title">NOTIFIKASI TANDA TANGAN DIGITAL</h2>
                        <span class="close">&times;</span>
                    </div>
                    <div class="modal-body">
                        <div class="loading">
                            <div class="loader"></div>
                        </div>
                        <div class="content-esign" data-page="main-menu">
                            <div class="table-responsive">
                                <input type="text" id="search-table" placeholder="Cari..." class="form-control mb-3">
                                <div id="esign-table"></div>
                            </div>
                            <div class="esign-actions">
                                <button class="btn-esign danger" onclick="Esign.CloseModal()">Tutup</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;

        $('body').append(Modal);
    },

    EventList: function() {
        $(document).on('click', '.close', Esign.CloseModal);
        
        $("#search-table").on("keyup", function() {
            Esign.table.setFilter([
                [
                    {field: "request", type: "like", value: this.value},
                    {field: "date", type: "like", value: this.value}
                ]
            ]);
        });
    },

    ShowModal: function() {
        $('#esign').fadeIn();
        $('.loading').show();
        $('.content-esign').hide();
        
        Esign.LoadData();
    },

    CloseModal: function() {
        $('#esign').fadeOut();
    },

    InitTable: function() {
        Esign.table = new Tabulator("#esign-table", {
            layout: "fitDataFill",
            pagination: true,
            paginationSize: 10,
            paginationSizeSelector: [10, 20, 50, 100],
            placeholder: "Tidak ada data", 
            initialSort: [{column: "date", dir: "asc"}],
            tooltipsHeader: true,
            tooltips: true,
            columns: [
                {
                    title: "ID Pengajuan",
                    field: "request", 
                    sorter: "string",
                    headerHozAlign: "left", 
                    hozAlign: "left",
                    formatter: function(cell) {
                        return "<div title='" + cell.getData().tooltip + "'>" + cell.getValue() + "</div>";
                    },
                    width: "60%"
                },
                {
                    title: "Tanggal Pengajuan", 
                    field: "date",
                    sorter: "string",
                    headerHozAlign: "left",
                    hozAlign: "left",
                    width: "25%"
                },
                {
                    title: "Fungsi",
                    field: "action", 
                    formatter: "html",
                    headerHozAlign: "center",
                    hozAlign: "center",
                    headerSort: false,
                    width: "15%"
                }
            ],
            height: "400px",
            responsiveLayout: "hide",
            movableColumns: false
        });
    },

    LoadData: function() {
        $.ajax({
            url: 'index.php?mod=e_sign&cmd=get_notification',
            dataType: 'json',
            success: function(response) {
                // Grouping data berdasarkan nomor pengajuan
                const groupedData = response.data.reduce((group, row) => {
                    if (!group[row.request_no]) {
                        const date = new Date(row.request_date);
                        const formattedDate = `${date.toLocaleString('id-ID', {
                            year: 'numeric',
                            month: 'long', 
                            day: 'numeric'
                        })} - ${date.getHours().toString().padStart(2,'0')}:${date.getMinutes().toString().padStart(2,'0')}`;

                        group[row.request_no] = {
                            request_no: row.request_no,
                            titles: [row.title], // Array title dimulai dengan judul data title awal
                            date: formattedDate,
                            erid: row.erid
                        };
                    } else {
                        // Jika nomor pengajuan sama, push title ke array
                        group[row.request_no].titles.push(row.title);
                    }
                    return group;
                }, {});

                // Mengubah data yang digrouping tadi jadi format untuk tabel Tabulator
                const items = Object.values(groupedData).map(item => {
                    // Gabungkan semua title dengan separator koma
                    const titles = item.titles.join(', ');

                    // Potong title jika lebih dari 40 karakter
                    const displayTitle = titles.length > 40 ? titles.substring(0, 40) + '...' : titles;
                    
                    // Format data untuk setiap row tabel
                    return {
                        request: `${item.request_no} # ${displayTitle}`,
                        date: item.date,
                        action: `<a href="main.php?mod=e_sign&cmd=riwayat&cari_no_pengajuan=${item.request_no}" class="btn-action">Lihat</a>`,
                        tooltip: titles
                    };
                });

                // Insert data ke tabel
                Esign.table.setData(items).then(() => {
                    Esign.table.redraw(true);
                    $('.loading').hide();
                    $('.content-esign').show();
                });
            },
            error: function(xhr, status, error) {
                console.error('Error loading data:', error);
                $('.content-esign').html('<div class="alert alert-danger">Error loading data.</div>');
                $('.loading').hide();
                $('.content-esign').show();
            }
        });
    },

    UpdateNotificationCount: function() {
        $.ajax({
            url: 'index.php?mod=e_sign&cmd=get_notification',
            dataType: 'json',
            success: function(response) {
                let count = 0;
                try {
                    count = response?.count || JSON.parse(response)?.count || 0;
                } catch(e) {
                    console.error('Error parsing notification count:', e);
                }
                
                const $notification = $('.esign-notification');
                if (count > 0) {
                    $notification.addClass('blink');
                    if (!document.querySelector('#blink-animation')) {
                        const style = document.createElement('style');
                        style.id = 'blink-animation';
                        style.textContent = `
                            @keyframes blink {
                                0% { opacity: 1; }
                                50% { opacity: 0; }
                                100% { opacity: 1; }
                            }
                            .blink {
                                animation: blink 1s infinite;
                            }
                        `;
                        document.head.appendChild(style);
                    }
                } else {
                    $notification.removeClass('blink');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error getting notification count:', error);
                $('.esign-notification').removeClass('blink');
            }
        });
    }
};

// Menggunakan window.onload karena agar bisa terbaca di templates/v5/ ataupun bukan templates/v5/
// Error jika menggunakan document.addEventListener('DOMContentLoaded', function() {
// Atau $(document).ready(function() {

// Saya buat try and catch karena pada saat pindah page dia load konten tapi css / JS nya belum atau tidak terload
// Jadi saya buat try and catch untuk load css dan JS nya jika document ready error maka akan di load dengan window.onload
// Ini karena ada template/v5 dan yang bukan template/v5
try {
    $(document).ready(function() {
        loadAssets();
    });
} catch (e) {
    window.onload = function() {
        loadAssets(); 
    };
}

function loadAssets() {
    // Load CSS
    const cssFiles = [
        'assets/esign/css/esign.css',
        'assets/esign/vendors/tabulator/css/tabulator.min.css'
    ];
    
    cssFiles.forEach(file => {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = file;
        document.head.appendChild(link);
    });

    // Load JS
    const script = document.createElement('script');
    script.src = 'assets/esign/vendors/tabulator/js/tabulator.min.js';
    script.onload = () => {
        Esign.Init();
    };
    document.head.appendChild(script);
}