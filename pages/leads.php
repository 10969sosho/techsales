<?php
$pageTitle = 'My Leads';
require_once __DIR__ . '/../includes/layout_sales.php';

// Fetch leads for current user
$userId = $_SESSION['user_id'];
$leads = fetchAll("SELECT * FROM leads WHERE user_id = ? ORDER BY created_at DESC", [$userId]);
?>

<div x-data="leadsApp()" x-cloak>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-800">My Leads</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola lead kamu di sini</p>
        </div>
        <a href="lead-form.php" class="inline-flex items-center justify-center gap-2 bg-purple-600 hover:bg-purple-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors text-sm sm:text-base">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Tambah Lead
        </a>
    </div>

    <!-- Search Box -->
    <div class="relative mb-4">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </div>
        <input
            type="text"
            x-model="searchQuery"
            placeholder="Cari nama perusahaan atau PIC..."
            class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 text-sm bg-white"
        >
    </div>

    <!-- Status Tabs -->
    <div class="flex overflow-x-auto gap-2 pb-2 mb-4 -mx-1 px-1 scrollbar-hide">
        <template x-for="tab in statusTabs" :key="tab.value">
            <button
                @click="activeTab = tab.value"
                :class="activeTab === tab.value
                    ? 'bg-purple-600 text-white shadow-sm'
                    : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200'"
                class="flex-shrink-0 px-4 py-2 rounded-lg text-sm font-medium transition-colors whitespace-nowrap"
                x-text="tab.label + ' (' + getCount(tab.value) + ')'"
            ></button>
        </template>
    </div>

    <!-- Leads Cards -->
    <div class="space-y-3">
        <template x-if="filteredLeads.length === 0">
            <div class="bg-white rounded-xl shadow-sm p-8 sm:p-12 text-center">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="text-gray-500 font-medium text-lg mb-1">Belum ada lead</p>
                <p class="text-gray-400 text-sm mb-4">Mulai tambahkan lead baru untuk memulai penjualan</p>
                <a href="lead-form.php" class="inline-flex items-center gap-2 bg-purple-600 hover:bg-purple-700 text-white font-semibold px-5 py-2.5 rounded-lg transition-colors text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Tambah Lead Pertama
                </a>
            </div>
        </template>

        <template x-for="lead in filteredLeads" :key="lead.id">
            <a
                :href="'lead-detail.php?id=' + lead.id"
                class="block bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-5 hover:shadow-md hover:border-purple-200 transition-all duration-200"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-gray-800 text-base sm:text-lg truncate" x-text="lead.company_name"></h3>
                        <div class="mt-1.5 space-y-1">
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <svg class="w-4 h-4 flex-shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="truncate" x-text="lead.pic_name || '-'"></span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <svg class="w-4 h-4 flex-shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span class="truncate" x-text="lead.phone || '-'"></span>
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-purple-600" x-text="lead.project_value ? formatRupiah(lead.project_value) : '-'"></span>
                            <template x-if="lead.product_interest">
                                <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full truncate max-w-[200px]" x-text="lead.product_interest"></span>
                            </template>
                        </div>
                    </div>
                    <div class="flex-shrink-0" x-html="getStatusBadge(lead.status)"></div>
                </div>
            </a>
        </template>
    </div>

    <!-- Lead count summary -->
    <template x-if="filteredLeads.length > 0">
        <p class="text-center text-sm text-gray-400 mt-4">
            Menampilkan <span x-text="filteredLeads.length"></span> dari <span x-text="leads.length"></span> lead
        </p>
    </template>
</div>

<script>
function leadsApp() {
    const leadsData = <?= json_encode($leads) ?>;

    return {
        leads: leadsData,
        searchQuery: '',
        activeTab: 'all',
        statusTabs: [
            { label: 'All', value: 'all' },
            { label: 'RAW', value: 'raw' },
            { label: 'ON MEETING', value: 'on_meeting' },
            { label: 'APPROVED', value: 'approved' },
            { label: 'PAID', value: 'paid' },
        ],
        get filteredLeads() {
            return this.leads.filter(lead => {
                const matchesTab = this.activeTab === 'all' || lead.status === this.activeTab;
                if (!matchesTab) return false;
                if (!this.searchQuery) return true;
                const q = this.searchQuery.toLowerCase();
                return (
                    (lead.company_name && lead.company_name.toLowerCase().includes(q)) ||
                    (lead.pic_name && lead.pic_name.toLowerCase().includes(q))
                );
            });
        },
        getCount(status) {
            if (status === 'all') return this.leads.length;
            return this.leads.filter(l => l.status === status).length;
        },
        formatRupiah(amount) {
            if (!amount) return '-';
            return 'Rp ' + Number(amount).toLocaleString('id-ID');
        },
        getStatusBadge(status) {
            const badges = {
                'raw': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">RAW</span>',
                'on_meeting': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">ON MEETING</span>',
                'approved': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">APPROVED</span>',
                'paid': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">PAID</span>',
            };
            return badges[status] || '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Unknown</span>';
        }
    };
}
</script>

<style>
    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }
</style>

<?php require_once __DIR__ . '/../includes/layout_footer.php'; ?>
