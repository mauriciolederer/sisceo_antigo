            </div> <!-- End container-fluid p-4 -->
        </div> <!-- End #content -->
    </div> <!-- End .wrapper -->

    <!-- Offline jQuery -->
    <script src="assets/js/jquery-3.7.1.min.js"></script>
    
    <!-- Offline Bootstrap Bundle with Popper -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    
    <!-- Offline Highcharts -->
    <script src="assets/plugins/highcharts/highcharts.js"></script>
    <script src="assets/plugins/highcharts/exporting.js"></script>
    <script src="assets/plugins/highcharts/offline-exporting.js"></script>
    <script src="assets/plugins/highcharts/export-data.js"></script>

    <!-- Offline DataTables & Select2 JS -->
    <script src="assets/plugins/datatables/datatables.min.js"></script>
    <script src="assets/plugins/select2/select2.min.js"></script>
    
    <!-- Custom Scripts -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Sidebar Toggle
            const sidebarBtn = document.getElementById('sidebarCollapse');
            if(sidebarBtn) {
                sidebarBtn.addEventListener('click', function () {
                    const sidebar = document.getElementById('sidebar');
                    if (sidebar.style.minWidth === '70px') {
                        sidebar.style.minWidth = '250px';
                        sidebar.style.maxWidth = '250px';
                        document.querySelectorAll('.components span, .sidebar-header h3 span').forEach(el => el.style.display = 'inline-block');
                    } else {
                        sidebar.style.minWidth = '70px';
                        sidebar.style.maxWidth = '70px';
                        document.querySelectorAll('.components span, .sidebar-header h3 span').forEach(el => el.style.display = 'none');
                    }
                });
            }
        });
        
        // Configuração Global Highcharts Responsivo com paleta Governamental
        if(typeof Highcharts !== 'undefined') {
            Highcharts.setOptions({
                lang: {
                    decimalPoint: ',',
                    thousandsSep: '.',
                    contextButtonTitle: 'Opções de Gráfico',
                    downloadJPEG: 'Baixar imagem JPEG',
                    downloadPNG: 'Baixar imagem PNG',
                    downloadSVG: 'Baixar vetor SVG',
                    downloadPDF: 'Baixar arquivo PDF',
                    viewFullscreen: 'Tela Cheia',
                    printChart: 'Imprimir',
                    downloadCSV: 'Baixar CSV',
                    downloadXLS: 'Baixar XLS'
                },
                colors: ['#3B5A38', '#D4AF37', '#2E4A2C', '#6C757D', '#52754E', '#FBC02D', '#34495e'],
                credits: { enabled: false }
            });
        }
    </script>
</body>
</html>
