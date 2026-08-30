<?php
$pageTitle = 'Sales Management';
require_once __DIR__ . '/../../includes/layout_admin.php';

// Get all sales users with performance data
$salesUsers = fetchAll("
    SELECT u.*, 
        (SELECT COUNT(*) FROM leads WHERE user_id = u.id) as total_leads,
        (SELECT COUNT(*) FROM leads WHERE user_id = u.id AND status = 'raw') as raw_count,
        (SELECT COUNT(*) FROM leads WHERE user_id = u.id AND status = 'on_meeting') as meeting_count,
        (SELECT COUNT(*) FROM leads WHERE user_id = u.id AND status = 'approved') as approved_count,
        (SELECT COUNT(*) FROM leads WHERE user_id = u.id AND status = 'paid') as paid_count,
        (SELECT COALESCE(SUM(project_value), 0) FROM leads WHERE user_id = u.id AND status IN ('approved','paid')) as total_revenue,
        (SELECT COALESCE(SUM(amount), 0) FROM commission_payments WHERE user_id = u.id) as total_commission
    FROM users u 
    WHERE u.role = 'sales' 
    ORDER BY u.name
");
?>

<div x-data="salesApp()" x-cloak>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Sales Management</h1>
            <p class="text-sm text-gray-500 mt-1">Lihat performa seluruh tim sales</p>
        </div>
        <div class="text-sm text-gray-500 bg-white px-4 py-2 rounded-lg border border-gray-200">
            Total Sales: <span class="font-bold text-gray-800" x-text="filteredSales.length"></span> orang
        </div>
    </div>

    <!-- Search Box -->
    <div class="relative mb-6">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
        <input
            type="text"
            x-model="searchQuery"
            placeholder="Cari nama sales..."
            class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm bg-white"
        >
    </div>

    <!-- Empty State -->
    <template x-if="filteredSales.length === 0">
        <div class="bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <p class="text-gray-500 font-medium text-lg mb-1">Tidak ada data sales ditemukan</p>
            <p class="text-gray-400 text-sm" x-show="searchQuery">Coba kata kunci pencarian lain</p>
            <p class="text-gray-400 text-sm" x-show="!searchQuery">Belum ada user dengan role sales</p>
        </div>
    </template>

    <!-- Sales Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        <template x-for="sales in filteredSales" :key="sales.id">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all duration-200 overflow-hidden">

                <!-- Card Header: Name + Email -->
                <div class="p-4 sm:p-5 border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-gradient-to-br from-red-500 to-orange-600 flex items-center justify-center text-white font-bold text-lg flex-shrink-0"
                             x-text="sales.name.charAt(0).toUpperCase()">
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-gray-800 text-base sm:text-lg truncate" x-text="sales.name"></h3>
                            <p class="text-xs sm:text-sm text-gray-500 truncate" x-text="sales.email"></p>
                        </div>
                    </div>
                </div>

                <!-- Card Body: Stats -->
                <div class="p-4 sm:p-5 space-y-4">

                    <!-- Total Leads -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 font-medium">Total Leads</span>
                        <span class="text-lg font-bold text-gray-800" x-text="sales.total_leads"></span>
                    </div>

                    <!-- Leads by Status (Colored Pills) -->
                    <div>
                        <p class="text-xs text-gray-400 font-medium uppercase tracking-wider mb-2">Leads by Status</p>
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                <span class="w-2 h-2 rounded-full bg-gray-400"></span>
                                Raw
                                <span class="font-bold" x-text="sales.raw_count"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">
                                <span class="w-2 h-2 rounded-full bg-yellow-400"></span>
                                Meeting
                                <span class="font-bold" x-text="sales.meeting_count"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                <span class="w-2 h-2 rounded-full bg-green-400"></span>
                                Approved
                                <span class="font-bold" x-text="sales.approved_count"></span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                <span class="w-2 h-2 rounded-full bg-blue-400"></span>
                                Paid
                                <span class="font-bold" x-text="sales.paid_count"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Revenue & Commission -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-emerald-50 rounded-lg p-3">
                            <p class="text-[11px] text-emerald-600 font-medium uppercase tracking-wider">Revenue</p>
                            <p class="text-sm sm:text-base font-bold text-emerald-700 mt-0.5 truncate" x-text="formatRupiah(sales.total_revenue)"></p>
                        </div>
                        <div class="bg-pink-50 rounded-lg p-3">
                            <p class="text-[11px] text-pink-600 font-medium uppercase tracking-wider">Komisi</p>
                            <p class="text-sm sm:text-base font-bold text-pink-700 mt-0.5 truncate" x-text="formatRupiah(sales.total_commission)"></p>
                        </div>
                    </div>
                </div>

                <!-- Card Footer: Detail Button -->
                <div class="px-4 sm:px-5 pb-4 sm:pb-5">
                    <a :href="'sales-detail.php?id=' + sales.id"
                       class="block w-full text-center bg-gradient-to-r from-red-500 to-orange-600 hover:from-red-600 hover:to-orange-700 text-white font-semibold py-2.5 rounded-lg transition-all text-sm shadow-sm hover:shadow">
                        Lihat Detail
                    </a>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
function salesApp() {
    const salesData = <?= json_encode($salesUsers) ?>;

    return {
        sales: salesData,
        searchQuery: '',
        get filteredSales() {
            if (!this.searchQuery) return this.sales;
            const q = this.searchQuery.toLowerCase();
            return this.sales.filter(s =>
                (s.name && s.name.toLowerCase().includes(q)) ||
                (s.email && s.email.toLowerCase().includes(q))
            );
        },
        formatRupiah(amount) {
            if (!amount || amount == 0) return 'Rp 0';
            return 'Rp ' + Number(amount).toLocaleString('id-ID');
        }
    };
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_footer.php'; ?>
