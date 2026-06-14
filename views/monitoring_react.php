<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require '../models/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>React View — SmartWaste Monitor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <style>
        /* ── React page wrapper pakai main-content ── */
        .react-wrapper { }

        .react-table { width:100%; border-collapse:collapse; font-size:.88rem; }
        .react-table thead th {
            background: linear-gradient(135deg, #c95555, #e06b6b);
            color: #fff;
            padding: 12px 14px;
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
        }
        .react-table thead th:first-child { border-radius:10px 0 0 0; }
        .react-table thead th:last-child  { border-radius:0 10px 0 0; }
        .react-table tbody tr { border-bottom:1px solid #f0dada; transition:background .15s; }
        .react-table tbody tr:hover { background:#FFFBF1; }
        .react-table tbody td { padding:11px 14px; vertical-align:middle; }

        .stats-row { display:flex; gap:14px; flex-wrap:wrap; margin-bottom:24px; }
        .stat-pill {
            background:#fff;
            border:1px solid #f0dada;
            border-radius:10px;
            padding:14px 20px;
            font-size:.88rem;
            min-width:100px;
            box-shadow:0 2px 8px rgba(224,107,107,.08);
        }
        .stat-pill strong { font-size:1.5rem; display:block; line-height:1; color:#3a2a2a; margin-bottom:4px; }
        .stat-pill span   { font-size:.78rem; color:#9a7a7a; }

        .search-bar { margin-bottom:16px; }
        .search-bar input {
            padding:9px 14px;
            border:1.5px solid #f0dada;
            border-radius:8px;
            width:280px;
            font-size:.9rem;
            background:#FFFBF1;
            color:#3a2a2a;
            transition:border-color .2s;
        }
        .search-bar input:focus { outline:none; border-color:#E06B6B; background:#fff; }

        .btn-detail  { background:#E06B6B; color:#fff; border:none; padding:5px 14px; border-radius:6px; cursor:pointer; font-size:.82rem; font-weight:600; transition:background .2s; }
        .btn-detail:hover { background:#c95555; }
        .btn-kembali { background:#FDEDB0; color:#3a2a2a; border:none; padding:8px 16px; border-radius:7px; cursor:pointer; margin-bottom:18px; font-weight:600; font-size:.88rem; transition:background .2s; }
        .btn-kembali:hover { background:#f5de8a; }

        .detail-card {
            background:#fff;
            border:1px solid #f0dada;
            border-radius:12px;
            padding:28px;
            max-width:580px;
            box-shadow:0 4px 20px rgba(224,107,107,.10);
        }
        .detail-card h2 { margin:0 0 16px; font-size:1.2rem; color:#3a2a2a; }
        .detail-card p  { margin:8px 0; font-size:.92rem; color:#3a2a2a; }

        .loading-msg { padding:40px 20px; text-align:center; color:#9a7a7a; font-size:1rem; }
        .error-msg   { padding:20px; color:#b91c1c; background:#fee2e2; border-radius:8px; border-left:4px solid #dc2626; }
        .empty-msg   { padding:40px 20px; text-align:center; color:#9a7a7a; }

        .react-badge {
            display:inline-block; padding:3px 10px; border-radius:20px;
            font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.4px;
        }
        .badge-kosong   { background:#dcfce7; color:#15803d; }
        .badge-penuh    { background:#fef9c3; color:#92400e; }
        .badge-overflow { background:#fee2e2; color:#b91c1c; }

        @media(max-width:768px){
            .stats-row { gap:8px; }
            .search-bar input { width:100%; }
        }
    </style>
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="main-content">
    <div class="react-wrapper" id="root"></div>
</div>

<?php require 'footer.php'; ?>

<script type="text/babel">
const { useState, useEffect } = React;

function Badge({ status }) {
    const cls = status === 'Kosong'   ? 'badge-kosong'
              : status === 'Penuh'    ? 'badge-penuh'
              : status === 'Overflow' ? 'badge-overflow'
              : 'badge-kosong';
    return <span className={`react-badge ${cls}`}>{status}</span>;
}

function DetailView({ item, onBack }) {
    return (
        <div>
            <button className="btn-kembali" onClick={onBack}>← Kembali ke Daftar</button>
            <div className="detail-card">
                <h2>🗑️ {item.lokasi_tempat_sampah}</h2>
                {item.foto_bukti ? (
                    <img
                        src={'../uploads/' + item.foto_bukti}
                        alt="Foto Bukti"
                        style={{ maxWidth:'100%', borderRadius:'10px', marginBottom:'16px', border:'2px solid #f0dada' }}
                        onError={e => e.target.style.display='none'}
                    />
                ) : <p style={{color:'#9a7a7a',fontStyle:'italic'}}>Tidak ada foto bukti.</p>}
                <p><strong>Status:</strong>&nbsp;<Badge status={item.status_kondisi} /></p>
                <p><strong>Volume Sampah:</strong> {item.volume_sampah}%</p>
                <p><strong>Waktu Monitoring:</strong> {new Date(item.waktu_monitoring).toLocaleString('id-ID')}</p>
                <p><strong>Deskripsi:</strong> {item.deskripsi || '—'}</p>
                <p style={{color:'#9a7a7a',fontSize:'.82rem'}}>ID Data: #{item.id}</p>
            </div>
        </div>
    );
}

function MonitoringApp() {
    const [data, setData]         = useState(null);
    const [error, setError]       = useState(null);
    const [selected, setSelected] = useState(null);
    const [search, setSearch]     = useState('');

    useEffect(() => {
        axios.get('../api_monitoring.php')
            .then(res => setData(Array.isArray(res.data.data) ? res.data.data : []))
            .catch(() => setError('Gagal memuat data dari API. Pastikan api_monitoring.php berjalan dengan benar.'));
    }, []);

    if (error) return <div className="error-msg">⚠ {error}</div>;
    if (!data) return <div className="loading-msg">⏳ Memuat data monitoring dari API...</div>;

    const total    = data.length;
    const kosong   = data.filter(d => d.status_kondisi === 'Kosong').length;
    const penuh    = data.filter(d => d.status_kondisi === 'Penuh').length;
    const overflow = data.filter(d => d.status_kondisi === 'Overflow').length;

    const filtered = data.filter(d =>
        d.lokasi_tempat_sampah.toLowerCase().includes(search.toLowerCase()) ||
        d.status_kondisi.toLowerCase().includes(search.toLowerCase())
    );

    if (selected) return <DetailView item={selected} onBack={() => setSelected(null)} />;

    return (
        <div>
            <h1 className="page-title">⚛ Monitoring Sampah — React View</h1>
            <p style={{color:'#9a7a7a', marginBottom:'20px', fontSize:'.9rem'}}>Data diambil langsung dari RESTful API</p>

            {/* Stats */}
            <div className="stats-row">
                <div className="stat-pill">
                    <strong>{total}</strong>
                    <span>Total Data</span>
                </div>
                <div className="stat-pill" style={{borderLeftColor:'#16a34a', borderLeftWidth:'4px'}}>
                    <strong style={{color:'#15803d'}}>{kosong}</strong>
                    <span>Kosong</span>
                </div>
                <div className="stat-pill" style={{borderLeftColor:'#d97706', borderLeftWidth:'4px'}}>
                    <strong style={{color:'#92400e'}}>{penuh}</strong>
                    <span>Penuh</span>
                </div>
                <div className="stat-pill" style={{borderLeftColor:'#dc2626', borderLeftWidth:'4px'}}>
                    <strong style={{color:'#b91c1c'}}>{overflow}</strong>
                    <span>Overflow</span>
                </div>
            </div>

            {/* Search */}
            <div className="search-bar">
                <input
                    type="text"
                    placeholder="🔍 Cari lokasi atau status..."
                    value={search}
                    onChange={e => setSearch(e.target.value)}
                />
            </div>

            {/* Table */}
            {filtered.length === 0 ? (
                <div className="empty-msg">
                    <p style={{fontSize:'2.5rem'}}>🗑️</p>
                    <p>Tidak ada data yang cocok dengan pencarian.</p>
                </div>
            ) : (
                <div style={{overflowX:'auto', borderRadius:'10px'}}>
                    <table className="react-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Lokasi Tempat Sampah</th>
                                <th>Waktu Monitoring</th>
                                <th>Volume (%)</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {filtered.map((item, idx) => (
                                <tr key={item.id}>
                                    <td>{idx + 1}</td>
                                    <td><strong>{item.lokasi_tempat_sampah}</strong></td>
                                    <td>{new Date(item.waktu_monitoring).toLocaleString('id-ID')}</td>
                                    <td style={{textAlign:'center'}}><strong>{item.volume_sampah}%</strong></td>
                                    <td><Badge status={item.status_kondisi} /></td>
                                    <td>
                                        <button className="btn-detail" onClick={() => setSelected(item)}>
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(<MonitoringApp />);
</script>
</body>
</html>
