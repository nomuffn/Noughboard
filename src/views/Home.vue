<template>
    <div v-if="selectedDashboard" class="home flex flex-col">
        <TheHeader
            :dashboards="dashboards"
            :selectedDashboard="selectedDashboard"
            @update:selectedDashboard="(val) => (selectedDashboard = val)"
            :user="user"
            @select-dashboard="selectDashboard"
            @show-login-modal="showLoginModal"
            @logout="logout"
        />
        <ActionButtons
            :user="user"
            :blocks="blocks"
            @add-block="addBlock"
            @export-db="exportDb"
            @import-db="importDb"
            @edit-dashboard="editDashboard"
            @save-to-cloud="saveToCloud"
            @fetch-from-cloud="fetchFromCloud"
        />

        <div class="flex">
            <TreeView
                v-if="selectedDashboard.useTree && selectedDashboard.tree && selectedDashboard.tree.length"
                :tree="selectedDashboard.tree"
                :selected-tree-node="selectedTreeNode"
                @update:selectedTreeNode="(val) => (selectedTreeNode = val)"
                :expanded-keys="selectedDashboard.treeExpandedKeys || {}"
                @update:expandedKeys="(val) => (selectedDashboard.treeExpandedKeys = val)"
                @node-expand="saveDashboard"
                @node-collapse="saveDashboard"
                @node-select="saveDashboard"
                @edit-tree-node="editTreeNode"
            />

            <div v-if="selectedDashboard.encrypt && !blocks.length">
                <InputText
                    :label="
                        selectedDashboard.initialEncrypt
                            ? 'Enter initial password to encrypt all blocks'
                            : 'Enter password to decrypt dashboard'
                    "
                    v-model="temporaryPassword"
                    @keyup.enter="loadDashboard"
                ></InputText>
            </div>
            <BlocksWrapper
                v-else
                :key="selectedDashboard.id + '-' + (getSelectedTreeNodeKey() || '')"
                class="flex-1"
                :dashboard="selectedDashboard"
                :blocks="blocks"
                @update="loadDashboard()"
                :decryption-pass="temporaryPassword"
            />
        </div>
    </div>
    <div v-else>
        <p>Something went wrong while loading a dashboard.</p>
        <p>Try refreshing the page (CTRL + F5).</p>
        <p class="my-2">If the issue persists, you can restore the default dashboard.</p>
        <Button label="Reset to Default Dashboard" @click="reset" />
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, getCurrentInstance } from 'vue'
import { db } from '../lib/db'
// import is needed for db functions: import {importDB, exportDB, importInto, peakImportFile} from "dexie-export-import";
import { importDB, exportDB, importInto, peakImportFile } from 'dexie-export-import'
import twitch from '@/lib/twitch'

import EditBlockModal from '@/components/modals/EditBlockModal.vue'
import EditDashboard from '@/components/modals/EditDashboard.vue'
import EditTreeNode from '@/components/modals/EditTreeNode.vue'
import LoginModal from '@/components/modals/LoginModal.vue'
import TheHeader from '@/components/layout/TheHeader.vue'
import ActionButtons from '@/components/layout/ActionButtons.vue'
import TreeView from '@/components/layout/TreeView.vue'
import api from '@/lib/api'

import defaultData from '@/lib/defaultData'

import { encrypt, decrypt } from '@/lib/encrypt'

const blocks = ref([])
const dashboards = ref(null)
const selectedDashboard = ref(null)
const temporaryPassword = ref(null)
const user = ref(null)

const { proxy } = getCurrentInstance()

const dashboardIndex = computed(() => {
    return selectedDashboard.value && dashboards.value
        ? dashboards.value.findIndex((item) => item.id == selectedDashboard.value.id)
        : 0
})

function getSelectedTreeNodeKey() {
    if (!selectedDashboard.value?.useTree) return null
    const val = selectedDashboard.value?.selectedTreeNode
    if (!val) return selectedDashboard.value?.tree?.[0]?.key || null
    if (typeof val === 'object') {
        const keys = Object.keys(val)
        return keys.length ? keys[0] : (selectedDashboard.value?.tree?.[0]?.key || null)
    }
    if (typeof val === 'string' && val.length) return val
    return selectedDashboard.value?.tree?.[0]?.key || null
}

const selectedTreeNode = computed({
    get() {
        if (selectedDashboard.value?.useTree && selectedDashboard.value?.tree?.length) {
            const val = selectedDashboard.value.selectedTreeNode
            if (val && typeof val === 'object' && Object.keys(val).length > 0) {
                return val
            }
            if (typeof val === 'string' && val.length > 0) {
                return { [val]: true }
            }
            const firstKey = selectedDashboard.value.tree[0].key
            return { [firstKey]: true }
        }
        return {}
    },
    set(val) {
        if (selectedDashboard.value) {
            selectedDashboard.value.selectedTreeNode = val
        }
    },
})

watch(selectedDashboard, async () => {
    console.log('watch selectedDashboard')
    await loadDashboard(true)
})

watch(
    () => selectedDashboard.value?.selectedTreeNode,
    async () => {
        console.log('watch selectedTreeNode')
        await loadDashboard()
        await saveDashboard()
    },
    { deep: true },
)

onMounted(async () => {
    await import(`@/assets/themes/bootstrap4-dark-blue/theme.css`)

    await loadDashboards()

    const token = localStorage.getItem('authToken')
    if (token) {
        await fetchUser()
    }

    if (window.location.hash) {
        window.location.href = window.location.hash.replace('#', '?')
    }

    twitch.handleToken()
})

async function saveDashboard() {
    console.log('saveDashboard')
    if (selectedDashboard.value) {
        await db.dashboards.put(selectedDashboard.value)
    }
}

function editTreeNode(treeNode) {
    proxy.$buefy.modal.open({
        parent: proxy,
        component: EditTreeNode,
        hasModalCard: true,
        trapFocus: true,
        props: { treeNode },
        events: {
            create: async (newNode) => {
                if (treeNode) {
                    if (!treeNode.children) treeNode.children = []
                    treeNode.children.push(newNode)
                } else {
                    if (!selectedDashboard.value.tree) selectedDashboard.value.tree = []
                    selectedDashboard.value.tree.push(newNode)
                }
                selectedDashboard.value.selectedTreeNode = { [newNode.key]: true }
                await saveDashboard()
                await loadDashboard()
            },
            update: async (newNode) => {
                treeNode.label = newNode.label
                await saveDashboard()
                await loadDashboard()
            },
            delete: async (deletedNode) => {
                if (!deletedNode || !selectedDashboard.value?.tree) return
                function removeNode(nodes, key) {
                    const idx = nodes.findIndex((n) => n.key === key)
                    if (idx !== -1) {
                        nodes.splice(idx, 1)
                        return true
                    }
                    for (const n of nodes) {
                        if (n.children && n.children.length) {
                            if (removeNode(n.children, key)) return true
                        }
                    }
                    return false
                }
                removeNode(selectedDashboard.value.tree, deletedNode.key)

                if (!selectedDashboard.value.tree.length) {
                    selectedDashboard.value.tree.push({
                        key: 'start',
                        label: 'Start',
                        children: [],
                    })
                }
                const firstKey = selectedDashboard.value.tree[0].key
                selectedDashboard.value.selectedTreeNode = { [firstKey]: true }
                await saveDashboard()
                await loadDashboard()
            },
        },
    })
}

async function loadDashboards() {
    dashboards.value = await db.dashboards.toArray()

    if (!dashboards.value.length) {
        await db.import(new Blob([defaultData]))
        return loadDashboards()
    }

    selectedDashboard.value = dashboards.value[dashboardIndex.value]
}

function selectDashboard(forward = true) {
    if (!dashboards.value || !dashboards.value.length) return
    const index = dashboardIndex.value
    let newIndex = index + (forward ? 1 : -1)
    if (newIndex >= dashboards.value.length) newIndex = 0
    else if (newIndex < 0) newIndex = dashboards.value.length - 1

    selectedDashboard.value = dashboards.value[newIndex]
}

async function editDashboard(neww = false, index = dashboardIndex.value) {
    proxy.$buefy.modal.open({
        parent: proxy,
        component: EditDashboard,
        hasModalCard: true,
        trapFocus: true,
        props: {
            dashboard: neww ? {} : { ...dashboards.value[index] },
            decryptionPass: temporaryPassword.value,
        },
        events: {
            close: async () => {
                await loadDashboards()
                if (neww || selectedDashboard.value >= dashboards.value.length) {
                    selectedDashboard.value = dashboards.value[dashboards.value.length - 1]
                } else {
                    selectedDashboard.value = dashboards.value[dashboardIndex.value]
                }
            },
            decrypt: () => {
                temporaryPassword.value = null
                loadDashboard()
            },
        },
    })
}

function addBlock(prefire = null) {
    proxy.$buefy.modal.open({
        parent: proxy,
        component: EditBlockModal,
        hasModalCard: true,
        trapFocus: true,
        props: {
            prefire,
            dashboardId: selectedDashboard.value.id,
            treeNodeKey: selectedDashboard.value.useTree
                ? getSelectedTreeNodeKey()
                : null,
        },
        events: {
            close: () => {
                loadDashboard()
            },
        },
    })
}

async function loadDashboard(switched = false) {
    console.log('loadDashboard')

    if (!selectedDashboard.value) return

    if (selectedDashboard.value.useTree) {
        if (!selectedDashboard.value.tree || !selectedDashboard.value.tree.length) {
            selectedDashboard.value.tree = [
                {
                    key: 'start',
                    label: 'Start',
                    children: [],
                },
            ]
            selectedDashboard.value.treeExpandedKeys = {}
            selectedDashboard.value.selectedTreeNode = { start: true }
            await db.dashboards.put(selectedDashboard.value)
        }
    }

    blocks.value = []
    let blocksQuery = db.blocks.filter(
        (block) => block.dashboard == selectedDashboard.value.id,
    )

    if (selectedDashboard.value.useTree && selectedDashboard.value.tree?.length) {
        const firstTreeNodeKey = selectedDashboard.value.tree[0].key

        if (!selectedDashboard.value.selectedTreeNode || switched) {
            selectedDashboard.value.selectedTreeNode = { [firstTreeNodeKey]: true }
        }

        const selectedKey = getSelectedTreeNodeKey() || firstTreeNodeKey

        blocksQuery = blocksQuery.filter((block) => {
            return (
                block.treeNode == selectedKey ||
                (selectedKey == firstTreeNodeKey ? !block.treeNode : false)
            )
        })
    }

    let loadedBlocks = await blocksQuery.toArray()

    if (selectedDashboard.value.encrypt) {
        if (selectedDashboard.value.initialEncrypt && temporaryPassword.value) {
            loadedBlocks = await db.blocks
                .filter((block) => block.dashboard == selectedDashboard.value.id)
                .toArray()

            await loadedBlocks
                .filter((block) => {
                    return block.inputValues instanceof Object
                })
                .forEach(async (block) => {
                    block.inputValues = encrypt(
                        block.inputValues,
                        temporaryPassword.value,
                    )
                    await db.blocks.put(block)
                })
            selectedDashboard.value.initialEncrypt = false
            return loadDashboard()
        } else {
            const unencryptedBlocks = loadedBlocks.filter((block) => {
                return block.inputValues instanceof Object
            })
            if (unencryptedBlocks.length == loadedBlocks.length) {
                selectedDashboard.value.initialEncrypt = true
                return
            }
            if (unencryptedBlocks.length > 0 && temporaryPassword.value) {
                loadedBlocks
                    .filter((block) => block.inputValues instanceof Object)
                    .forEach(async (block) => {
                        await db.blocks.put({
                            ...block,
                            inputValues: encrypt(
                                block.inputValues,
                                temporaryPassword.value,
                            ),
                        })
                    })
                return loadDashboard()
            }
        }

        if (!temporaryPassword.value) {
            return
        }

        try {
            loadedBlocks.forEach((block) => {
                decrypt(block.inputValues, temporaryPassword.value)
            })
        } catch (e) {
            temporaryPassword.value = null
            return proxy.$toast.open({
                message: 'Incorrect password.',
                type: 'is-danger',
            })
        }
    }

    blocks.value = loadedBlocks
}

async function exportDb() {
    let dbBlob = await db.export()
    dbBlob = await dbBlob.text()
    console.log(dbBlob)
    navigator.clipboard.writeText(dbBlob)
    proxy.$buefy.dialog.alert({
        canCancel: true,
        title: 'Data Export',
        message: 'Database backup copied to your clipboard in JSON format.',
        confirmText: 'OK',
        canCancel: ['escape', 'outside'],
    })
}

function importDb() {
    proxy.$buefy.dialog.prompt({
        title: `Import Database Backup`,
        message: `Paste exported JSON to restore database (this will overwrite existing local data):`,
        canCancel: true,
        onConfirm: async (json) => {
            await db.tables.forEach(async (table) => {
                await table.clear()
            })
            await db.import(new Blob([json]))
            loadDashboards()
        },
        cancelText: 'Cancel',
        confirmText: 'Import & Overwrite',
    })
}

async function reset() {
    await db.tables.forEach(async (table) => {
        await table.clear()
    })
    await db.import(new Blob([defaultData]))
    window.history.go()
}

function showLoginModal() {
    proxy.$buefy.modal.open({
        parent: proxy,
        component: LoginModal,
        hasModalCard: true,
        trapFocus: true,
        events: {
            register,
            login,
        },
    })
}

async function login(credentials) {
    try {
        const response = await api.post('/login', credentials)
        const token = response.data.token
        localStorage.setItem('authToken', token)
        await fetchUser()
        proxy.$buefy.modal.getTop().close()
    } catch (error) {
        const errorMessage = error.response?.data?.message || 'An unknown error occurred.'
        proxy.$toast.open({
            message: `Login failed: ${errorMessage}`,
            type: 'is-danger',
        })
    }
}

async function fetchUser() {
    try {
        const response = await api.get('/user')
        user.value = response.data
    } catch (error) {
        logout()
    }
}

async function register(credentials) {
    try {
        await api.post('/register', credentials)
        proxy.$toast.open({
            message: 'Registration successful! You can now log in.',
            type: 'is-success',
        })
    } catch (error) {
        const errorMessage = error.response?.data?.message || 'An unknown error occurred.'
        proxy.$toast.open({
            message: `Registration failed: ${errorMessage}`,
            type: 'is-danger',
        })
    }
}

async function logout() {
    try {
        await api.post('/logout')
    } catch (error) {
        console.error('Logout failed on backend, but logging out on frontend.', error)
    } finally {
        localStorage.removeItem('authToken')
        user.value = null
    }
}

async function saveToCloud() {
    proxy.$toast.open({ message: 'Saving to cloud...', type: 'is-info' })
    try {
        const payload = {
            dashboards: await db.dashboards.toArray(),
            blocks: await db.blocks.toArray(),
            tasks: await db.tasks.toArray(),
            states: await db.states.toArray(),
        }

        await api.post('/data', payload)

        proxy.$toast.open({
            message: 'Successfully saved to cloud!',
            type: 'is-success',
        })
    } catch (error) {
        const errorMessage = error.response?.data?.message || 'An unknown error occurred.'
        proxy.$toast.open({
            message: `Failed to save to cloud: ${errorMessage}`,
            type: 'is-danger',
        })
    }
}

function fetchFromCloud() {
    proxy.$buefy.dialog.confirm({
        title: 'Fetch From Cloud',
        message:
            'Are you sure you want to fetch data from the cloud? This will **overwrite all your local data**.',
        confirmText: 'Fetch and Overwrite',
        type: 'is-danger',
        onConfirm: async () => {
            proxy.$toast.open({ message: 'Fetching from cloud...', type: 'is-info' })
            try {
                const response = await api.get('/data')
                const data = response.data

                await db.tasks.clear()
                await db.states.clear()
                await db.blocks.clear()
                await db.dashboards.clear()

                await db.dashboards.bulkAdd(data.dashboards)
                await db.blocks.bulkAdd(data.blocks)
                await db.tasks.bulkAdd(data.tasks)
                await db.states.bulkAdd(data.states)

                await loadDashboards()

                proxy.$toast.open({
                    message: 'Successfully fetched from cloud!',
                    type: 'is-success',
                })
            } catch (error) {
                const errorMessage = error.response?.data?.message || 'An unknown error occurred.'
                proxy.$toast.open({
                    message: `Failed to fetch from cloud: ${errorMessage}`,
                    type: 'is-danger',
                })
            }
        },
    })
}
</script>
<style lang="scss">
// @import '@/assets/themes/bootstrap4-dark-blue/theme.css';

@import 'primevue/resources/primevue.min.css';
@import 'primeicons/primeicons.css';

.buttons {
    background-color: var(--surface-a);
}

.dropdown-menu {
    min-width: 0 !important;
}

.p-tree {
    border: none;
    padding: 0;
}
.tree {
    margin-right: 20px;
}
.dashboard-selector.p-dropdown {
    .p-dropdown-label.p-inputtext {
        font-size: 1.5rem;
        font-weight: bold;
    }
}

.p-tree.p-component {
    padding: 0;
    border: none;
    background: none;
    // .p-treenode-content {
    //     padding-right: 30px !important;
    // }

    .p-treenode-label {
        width: 100%;
    }
}
</style>
