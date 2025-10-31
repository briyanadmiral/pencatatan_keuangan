<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencatatan Keuangan Harian</title>
    <!-- Memuat Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Menggunakan font Inter -->
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen py-10">

    <div class="w-full max-w-3xl mx-auto p-4 md:p-6">
        
        <!-- Judul -->
        <h1 class="text-3xl md:text-4xl font-bold text-center text-gray-800 mb-8">
            Pencatatan Keuangan Harian
        </h1>

        <!-- Ringkasan Saldo -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <!-- Total Pemasukkan -->
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <h3 class="text-sm font-medium text-gray-500">Total Pemasukkan</h3>
                <p id="total-pemasukkan" class="text-2xl font-bold text-green-600 mt-1">Rp 0</p>
            </div>
            <!-- Total Pengeluaran -->
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <h3 class="text-sm font-medium text-gray-500">Total Pengeluaran</h3>
                <p id="total-pengeluaran" class="text-2xl font-bold text-red-600 mt-1">Rp 0</p>
            </div>
            <!-- Selisih / Saldo -->
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <h3 class="text-sm font-medium text-gray-500">Saldo Akhir</h3>
                <p id="total-selisih" class="text-2xl font-bold text-gray-800 mt-1">Rp 0</p>
            </div>
        </div>

        <!-- Form Input Transaksi -->
        <div class="bg-white p-6 rounded-xl shadow-lg mb-8 border border-gray-200">
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Tambah Transaksi Baru</h2>
            <form id="transaction-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Deskripsi -->
                    <div>
                        <label for="desc-input" class="block text-sm font-medium text-gray-700">Deskripsi</label>
                        <input type="text" id="desc-input" required
                               class="w-full mt-1 p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500"
                               placeholder="Cth: Beli kopi">
                    </div>
                    <!-- Tipe Transaksi -->
                    <div>
                        <label for="type-select" class="block text-sm font-medium text-gray-700">Tipe</label>
                        <select id="type-select" class="w-full mt-1 p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukkan</option>
                        </select>
                    </div>
                </div>
                <!-- Jumlah (Amount) -->
                <div>
                    <label for="amount-input" class="block text-sm font-medium text-gray-700">Jumlah (Rp)</label>
                    <input type="number" id="amount-input" required min="0"
                           class="w-full mt-1 p-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500"
                           placeholder="Cth: 25000">
                </div>
                <!-- Tombol Simpan -->
                <button type="submit" 
                        class="w-full mt-4 bg-blue-600 text-white p-3 rounded-lg font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-transform transform active:scale-[0.98]">
                    Simpan Transaksi
                </button>
            </form>
        </div>

        <!-- Daftar Riwayat Transaksi -->
        <div>
            <h2 class="text-2xl font-semibold text-gray-700 mb-4">
                Riwayat Transaksi
            </h2>
            <div id="transactions-list" class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                <!-- Transaksi akan muncul di sini -->
                <p id="loading-state" class="text-gray-500 text-center p-6">Memuat riwayat transaksi...</p>
            </div>
        </div>

        <!-- Info User ID untuk Keperluan Teknis -->
        <div id="user-info" class="text-center text-xs text-gray-400 mt-6 pt-4 border-t border-gray-300">
            <!-- User ID akan ditampilkan di sini -->
        </div>

    </div>

    <!-- Firebase SDK -->
    <script type="module">
        // Impor fungsi-fungsi yang diperlukan dari Firebase SDK
        import { initializeApp } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-app.js";
        import { 
            getAuth, 
            signInAnonymously, 
            signInWithCustomToken, 
            onAuthStateChanged 
        } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-auth.js";
        import { 
            getFirestore, 
            collection, 
            addDoc, 
            query, 
            onSnapshot, 
            serverTimestamp, 
            doc, 
            deleteDoc,
            setLogLevel
        } from "https://www.gstatic.com/firebasejs/11.6.1/firebase-firestore.js";

        // --- Konfigurasi dan Inisialisasi Firebase ---
        
        setLogLevel('Debug');
        const firebaseConfig = JSON.parse(typeof __firebase_config !== 'undefined' ? __firebase_config : '{}');
        const appId = typeof __app_id !== 'undefined' ? __app_id : 'default-app-id';
        const initialAuthToken = typeof __initial_auth_token !== 'undefined' ? __initial_auth_token : null;

        let db, auth, currentUserId;

        const app = initializeApp(firebaseConfig);
        db = getFirestore(app);
        auth = getAuth(app);

        // --- Variabel DOM ---
        const totalPemasukkanEl = document.getElementById('total-pemasukkan');
        const totalPengeluaranEl = document.getElementById('total-pengeluaran');
        const totalSelisihEl = document.getElementById('total-selisih');
        const transactionForm = document.getElementById('transaction-form');
        const descInput = document.getElementById('desc-input');
        const amountInput = document.getElementById('amount-input');
        const typeSelect = document.getElementById('type-select');
        const transactionsList = document.getElementById('transactions-list');
        const userInfoDisplay = document.getElementById('user-info');
        const loadingState = document.getElementById('loading-state');

        // --- Fungsi Utilitas ---
        
        /**
         * Memformat angka menjadi format mata uang IDR (Rupiah).
         */
        function formatCurrency(number) {
            return new Intl.NumberFormat('id-ID', { 
                style: 'currency', 
                currency: 'IDR',
                minimumFractionDigits: 0 
            }).format(number);
        }

        // --- Autentikasi Firebase ---
        
        onAuthStateChanged(auth, async (user) => {
            if (user) {
                console.log('User terautentikasi:', user.uid);
                currentUserId = user.uid;
                userInfoDisplay.textContent = `ID Pengguna: ${currentUserId}`;
                loadTransactions(currentUserId);
            } else {
                console.log('User belum login, mencoba autentikasi...');
                currentUserId = null;
                userInfoDisplay.textContent = 'Autentikasi...';
                try {
                    if (initialAuthToken) {
                        await signInWithCustomToken(auth, initialAuthToken);
                    } else {
                        await signInAnonymously(auth);
                    }
                } catch (error) {
                    console.error('Error saat autentikasi:', error);
                    userInfoDisplay.textContent = 'Gagal autentikasi.';
                }
            }
        });

        // --- Fungsi-Fungsi Firestore ---

        /**
         * Memuat transaksi dan menghitung total secara real-time.
         */
        function loadTransactions(userId) {
            if (!userId) return;

            // Path koleksi baru untuk data keuangan
            const transactionsColPath = `artifacts/${appId}/users/${userId}/transaksi-keuangan`;
            const transactionsCol = collection(db, transactionsColPath);
            const q = query(transactionsCol); // Tidak pakai orderBy

            console.log(`Mendengarkan perubahan pada: ${transactionsColPath}`);

            onSnapshot(q, (snapshot) => {
                transactionsList.innerHTML = ''; // Kosongkan daftar
                let totalIncome = 0;
                let totalExpense = 0;

                if (snapshot.empty) {
                    transactionsList.innerHTML = '<p class="text-gray-500 text-center p-6">Belum ada transaksi.</p>';
                } else {
                    // Ambil, urutkan, dan proses data
                    const transactions = snapshot.docs.map(doc => ({ id: doc.id, ...doc.data() }));

                    // Urutkan berdasarkan createdAt (terbaru di atas) di client-side
                    transactions.sort((a, b) => {
                        const dateA = a.createdAt?.toDate ? a.createdAt.toDate() : new Date(0);
                        const dateB = b.createdAt?.toDate ? b.createdAt.toDate() : new Date(0);
                        return dateB - dateA;
                    });

                    transactions.forEach(tx => {
                        // Hitung total
                        if (tx.type === 'income') {
                            totalIncome += tx.amount;
                        } else if (tx.type === 'expense') {
                            totalExpense += tx.amount;
                        }
                        // Tampilkan ke daftar
                        renderTransaction(tx.id, tx);
                    });
                }

                // Hitung selisih
                const balance = totalIncome - totalExpense;

                // Update UI Ringkasan
                totalPemasukkanEl.textContent = formatCurrency(totalIncome);
                totalPengeluaranEl.textContent = formatCurrency(totalExpense);
                totalSelisihEl.textContent = formatCurrency(balance);

                // Atur warna saldo
                totalSelisihEl.classList.remove('text-green-600', 'text-red-600', 'text-gray-800');
                if (balance > 0) {
                    totalSelisihEl.classList.add('text-green-600');
                } else if (balance < 0) {
                    totalSelisihEl.classList.add('text-red-600');
                } else {
                    totalSelisihEl.classList.add('text-gray-800');
                }

            }, (error) => {
                console.error("Error saat mengambil transaksi:", error);
                transactionsList.innerHTML = '<p class="text-red-500 text-center p-6">Gagal memuat transaksi.</p>';
            });
        }

        /**
         * Menampilkan satu item transaksi ke dalam DOM.
         */
        function renderTransaction(id, tx) {
            const itemDiv = document.createElement('div');
            itemDiv.className = 'flex justify-between items-center p-4 border-b border-gray-200 last:border-b-0';

            const isIncome = tx.type === 'income';
            const amountColor = isIncome ? 'text-green-600' : 'text-red-600';
            const amountSign = isIncome ? '+' : '-';

            let txDate = '';
            if (tx.createdAt && tx.createdAt.toDate) {
                txDate = tx.createdAt.toDate().toLocaleDateString('id-ID', {
                    day: '2-digit', month: 'short', year: 'numeric'
                });
            }

            itemDiv.innerHTML = `
                <div class="flex-1 mr-4">
                    <p class="font-medium text-gray-800">${escapeHTML(tx.description)}</p>
                    <p class="text-xs text-gray-500">${txDate}</p>
                </div>
                <div class="flex items-center">
                    <p class="font-semibold ${amountColor} text-right mr-4">
                        ${amountSign} ${formatCurrency(tx.amount)}
                    </p>
                    <button data-id="${id}" class="delete-btn text-gray-400 hover:text-red-600 p-1">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            `;

            // Tambahkan event listener untuk tombol hapus
            itemDiv.querySelector('.delete-btn').addEventListener('click', handleDeleteTransaction);
            transactionsList.appendChild(itemDiv);
        }

        /**
         * Menangani penyimpanan transaksi baru.
         */
        async function handleSaveTransaction(e) {
            e.preventDefault();
            const description = descInput.value.trim();
            const amount = parseFloat(amountInput.value);
            const type = typeSelect.value;

            if (!description || isNaN(amount) || amount <= 0) {
                // Seharusnya tidak terjadi karena ada 'required' dan 'min=0' di HTML, tapi bagus untuk validasi
                console.warn('Input tidak valid.');
                return; 
            }

            if (!currentUserId) {
                console.error('User ID tidak ditemukan, tidak bisa menyimpan.');
                return;
            }

            const transactionsColPath = `artifacts/${appId}/users/${currentUserId}/transaksi-keuangan`;
            
            try {
                await addDoc(collection(db, transactionsColPath), {
                    description: description,
                    amount: amount,
                    type: type,
                    createdAt: serverTimestamp()
                });
                
                console.log('Transaksi berhasil disimpan!');
                transactionForm.reset(); // Reset form setelah berhasil
            } catch (error) {
                console.error('Error saat menyimpan transaksi:', error);
            }
        }

        /**
         * Menangani penghapusan transaksi.
         */
        async function handleDeleteTransaction(e) {
            const confirmation = confirm('Apakah Anda yakin ingin menghapus transaksi ini?');
            if (!confirmation) {
                return;
            }

            const button = e.currentTarget;
            const txId = button.dataset.id;

            if (!txId || !currentUserId) {
                console.error('ID transaksi atau User ID tidak ditemukan.');
                return;
            }

            const docPath = `artifacts/${appId}/users/${currentUserId}/transaksi-keuangan/${txId}`;
            
            try {
                await deleteDoc(doc(db, docPath));
                console.log('Transaksi berhasil dihapus!');
                // onSnapshot akan otomatis memperbarui UI
            } catch (error) {
                console.error('Error saat menghapus transaksi:', error);
            }
        }

        /**
         * Fungsi utilitas untuk menghindari XSS
         */
        function escapeHTML(str) {
            return str.replace(/[&<>"']/g, function(m) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                }[m];
            });
        }

        // --- Event Listeners ---
        transactionForm.addEventListener('submit', handleSaveTransaction);

    </script>
</body>
</html>

