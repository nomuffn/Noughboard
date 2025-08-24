<template>
    <div v-if="selectedDashboard" class="home flex flex-col">
        <TheHeader
            :dashboards="dashboards"
            :selected-dashboard.sync="selectedDashboard"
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
                v-if="selectedDashboard.useTree && selectedDashboard.tree"
                :tree="selectedDashboard.tree"
                :selected-tree-node.sync="selectedTreeNode"
                :expanded-keys.sync="selectedDashboard.treeExpandedKeys"
                @node-expand="saveDashboard"
                @node-collapse="saveDashboard"
                @node-select="saveDashboard"
                @edit-tree-node="editTreeNode"
            />

            <div v-if="this.selectedDashboard.encrypt && !this.blocks.length">
                <InputText
                    :label="
                        selectedDashboard.initialEncrypt
                            ? 'Enter initial password to encrypt all blocks'
                            : 'Enter password to decrypt dashboard'
                    "
                    v-model="temporaryPassword"
                    @keyup.enter.native="loadDashboard"
                ></InputText>
            </div>
            <BlocksWrapper
                v-else
                class="flex-1"
                :dashboard="selectedDashboard"
                :blocks="blocks"
                @update="loadDashboard()"
                :decryptionPass="temporaryPassword"
            />
        </div>
    </div>
    <div v-else>
        <p>Something went wrong while loading a dashboard.</p>
        <p>Try CTRL F5</p>
        <p>If nothing works...</p>
        <Button label="reset and delete EVERYTHING? (on this site)" @click="reset" />
    </div>
</template>

<script>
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

export default {
    name: 'Home',
    components: {
        TheHeader,
        ActionButtons,
        TreeView,
    },
    data() {
        return {
            // cant use live query, it would loop the saves, can probably be throttled but this is fine for now. dont need livequeries
            blocks: [],
            dashboards: null,
            selectedDashboard: null,
            temporaryPassword: null,
            user: null,
        }
    },
    watch: {
        selectedDashboard(newval, oldval) {
            console.log('watch selectedDashboard')
            this.loadDashboard()
        },
        selectedTreeNode(newval, oldval) {
            console.log('watch selectedTreeNode')
            this.loadDashboard()
            this.saveDashboard() // for selectedTreeNode
        },
    },
    async created() {
        await import(`@/assets/themes/bootstrap4-dark-blue/theme.css`)
    },
    async mounted() {
        await this.loadDashboards()

        const token = localStorage.getItem('authToken');
        if (token) {
            this.fetchUser();
        }

        // this.$toast.open({
        //     duration: 5000,
        //     message: `danger toast test, Something's not good, also I'm on <b>bottom</b>`,
        //     position: 'is-bottom',
        //     type: 'is-danger',
        // })

        // hash redirects
        if (this.$route.hash) {
            window.location.href = this.$route.hash.replace('#', '?')
        }

        twitch.handleToken()
    },
    computed: {
        dashboardIndex() {
            return this.selectedDashboard
                ? this.dashboards.findIndex(
                      (item) => item.id == this.selectedDashboard.id,
                  )
                : 0
        },
        selectedTreeNode: {
            get() {
                if (this.selectedDashboard?.useTree)
                    return (
                        this.selectedDashboard?.selectedTreeNode ||
                        this.selectedDashboard.tree[0].key
                    )
                return null
            },
            set(val) {
                this.selectedDashboard.selectedTreeNode = val
            },
        },
    },
    methods: {
        async saveDashboard() {
            console.log('saveDashboard')
            await db.dashboards.put(this.selectedDashboard)
        },
        editTreeNode(treeNode) {
            this.$buefy.modal.open({
                parent: this,
                component: EditTreeNode,
                hasModalCard: true,
                trapFocus: true,
                props: { treeNode },
                events: {
                    create: async (newNode) => {
                        if (treeNode) {
                            treeNode.children.push(newNode)
                        } else {
                            this.selectedDashboard.tree.push(newNode)
                        }
                        await this.saveDashboard()
                    },
                    update: async (newNode) => {
                        treeNode.label = newNode.label
                        await this.saveDashboard()
                    },
                },
            })
        },
        async loadDashboards() {
            this.dashboards = await db.dashboards.toArray()

            if (!this.dashboards.length) {
                await db.import(new Blob([defaultData]))
                return this.loadDashboards()
            }

            this.selectedDashboard = this.dashboards[this.dashboardIndex]
        },
        selectDashboard(forward = true) {
            const index = this.dashboardIndex
            let newIndex = index + (forward ? 1 : -1)
            if (newIndex >= this.dashboards.length) newIndex = 0
            else if (newIndex < 0) newIndex = this.dashboards.length - 1

            this.selectedDashboard = this.dashboards[newIndex]
        },
        async editDashboard(neww = false, index = this.dashboardIndex) {
            this.$buefy.modal.open({
                parent: this,
                component: EditDashboard,
                hasModalCard: true,
                trapFocus: true,
                props: {
                    dashboard: neww ? {} : { ...this.dashboards[index] },
                    decryptionPass: this.temporaryPassword,
                },
                events: {
                    close: async () => {
                        await this.loadDashboards()
                        if (neww || this.selectedDashboard >= this.dashboards.length) {
                            this.selectedDashboard =
                                this.dashboards[this.dashboards.length - 1]
                        } else {
                            this.selectedDashboard = this.dashboards[this.dashboardIndex]
                        }
                    },
                    decrypt: () => {
                        this.temporaryPassword = null
                        this.loadDashboard()
                    },
                },
            })
        },
        addBlock(prefire = null) {
            this.$buefy.modal.open({
                parent: this,
                component: EditBlockModal,
                hasModalCard: true,
                trapFocus: true,
                props: {
                    prefire,
                    dashboardId: this.selectedDashboard.id,
                    treeNodeKey: this.selectedDashboard.useTree
                        ? Object.keys(this.selectedTreeNode)[0]
                        : null,
                },
                events: {
                    close: () => {
                        this.loadDashboard()
                    },
                },
            })
        },
        async loadDashboard(switched = false) {
            console.log('loadDashboard')
            // ? might loop with watcher
            // ? redundant? this.selectedDashboard = this.dashboards[this.dashboardIndex]

            if (this.selectedDashboard.useTree) {
                if (!this.selectedDashboard.tree) {
                    await db.dashboards.put({
                        ...this.selectedDashboard,
                        treeExpandedKeys: {},
                        tree: [
                            {
                                key: 'start',
                                label: 'Start',
                                children: [],
                            },
                        ],
                    })
                    return await this.loadDashboards()
                }
            }

            this.blocks = [] // dont reuse components
            let blocks = await db.blocks.filter(
                (block) => block.dashboard == this.selectedDashboard.id,
            )

            if (this.selectedDashboard.useTree) {
                const firstTreeNodeKey = this.selectedDashboard.tree[0].key

                if (!this.selectedTreeNode || switched) {
                    this.selectedTreeNode = { [firstTreeNodeKey]: true }
                }

                const selectedTreeNodeKey = Object.keys(this.selectedTreeNode)[0]
                blocks = blocks.filter((block) => {
                    return (
                        block.treeNode == selectedTreeNodeKey ||
                        (firstTreeNodeKey == selectedTreeNodeKey
                            ? !block.treeNode
                            : false)
                    )
                })
            }

            blocks = await blocks.toArray()

            // encryption enabled
            // TODO clean this up please at some point :)
            if (this.selectedDashboard.encrypt) {
                // initial encrypt, encrypt all blocks inputValues; include treenodes
                if (this.selectedDashboard.initialEncrypt && this.temporaryPassword) {
                    blocks = await db.blocks
                        .filter((block) => block.dashboard == this.selectedDashboard.id)
                        .toArray()

                    await blocks
                        .filter((block) => {
                            return block.inputValues instanceof Object
                        })
                        .forEach(async (block) => {
                            block.inputValues = encrypt(
                                block.inputValues,
                                this.temporaryPassword,
                            )
                            await db.blocks.put(block)
                        })
                    this.selectedDashboard.initialEncrypt = false
                    return this.loadDashboard()
                } else {
                    const unencryptedBlocks = blocks.filter((block) => {
                        return block.inputValues instanceof Object
                    })
                    if (unencryptedBlocks.length == blocks.length) {
                        // all objects are unencrypted, start it again with initialEncrypt
                        this.selectedDashboard.initialEncrypt = true
                        return
                    }
                    if (unencryptedBlocks.length > 0 && this.temporaryPassword) {
                        // encrypt remaining or new blocks
                        blocks
                            .filter((block) => block.inputValues instanceof Object)
                            .forEach(async (block) => {
                                await db.blocks.put({
                                    ...block,
                                    inputValues: encrypt(
                                        block.inputValues,
                                        this.temporaryPassword,
                                    ),
                                })
                            })
                        return this.loadDashboard()
                    }
                }

                if (!this.temporaryPassword) {
                    return
                }

                try {
                    blocks.forEach((block) => {
                        decrypt(block.inputValues, this.temporaryPassword)
                    })
                } catch (e) {
                    this.temporaryPassword = null
                    return this.$toast.open({
                        message: 'wrong password :p',
                        type: 'is-danger',
                    })
                }
            }

            this.blocks = blocks
        },
        async exportDb() {
            let dbBlob = await db.export()
            dbBlob = await dbBlob.text()
            console.log(dbBlob)
            navigator.clipboard.writeText(dbBlob)
            this.$buefy.dialog.alert({
                canCancel: true,
                title: 'Data Export',
                message: 'Copied to your clipboard in JSON format',
                confirmText: 'jupijej',
                canCancel: ['escape', 'outside'],
            })
        },
        importDb() {
            this.$buefy.dialog.prompt({
                title: `EVERYTHING WILL BE DELETED!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!`,
                message: `Enter json from export:`,
                canCancel: true,
                onConfirm: async (json) => {
                    await db.tables.forEach(async (table) => {
                        await table.clear()
                    })
                    await db.import(new Blob([json]))
                    this.loadDashboards()
                },
                cancelText: 'pls dont',
                confirmText: 'YES DELETE AND REPLACE EVERYTHING!!!',
            })
        },
        async reset() {
            await db.tables.forEach(async (table) => {
                await table.clear()
            })
            await db.import(new Blob([defaultData]))
            window.history.go()
        },

        showLoginModal() {
            this.$buefy.modal.open({
                parent: this,
                component: LoginModal,
                hasModalCard: true,
                trapFocus: true,
                events: {
                    register: this.register,
                    login: this.login,
                },
            });
        },

        async login(credentials) {
            try {
                const response = await api.post('/login', credentials);
                const token = response.data.token;
                localStorage.setItem('authToken', token);
                await this.fetchUser();
                // Close the modal on successful login
                this.$buefy.modal.getTop().close();
            } catch (error) {
                const errorMessage = error.response?.data?.message || 'An unknown error occurred.';
                this.$toast.open({
                    message: `Login failed: ${errorMessage}`,
                    type: 'is-danger',
                });
            }
        },

        async fetchUser() {
            try {
                const response = await api.get('/user');
                this.user = response.data;
            } catch (error) {
                // This can happen if the token is expired
                this.logout();
            }
        },

        async register(credentials) {
            try {
                await api.post('/register', credentials);
                this.$toast.open({
                    message: 'Registration successful! You can now log in.',
                    type: 'is-success',
                });
                // Optionally close the modal on success
                // this.$buefy.modal.close();
            } catch (error) {
                const errorMessage = error.response?.data?.message || 'An unknown error occurred.';
                this.$toast.open({
                    message: `Registration failed: ${errorMessage}`,
                    type: 'is-danger',
                });
            }
        },

        async logout() {
            try {
                await api.post('/logout');
            } catch (error) {
                // Handle errors, but logout on the frontend anyway
                console.error("Logout failed on backend, but logging out on frontend.", error);
            } finally {
                localStorage.removeItem('authToken');
                this.user = null;
            }
        },

        async saveToCloud() {
            this.$toast.open({ message: 'Saving to cloud...', type: 'is-info' });
            try {
                const payload = {
                    dashboards: await db.dashboards.toArray(),
                    blocks: await db.blocks.toArray(),
                    tasks: await db.tasks.toArray(),
                    states: await db.states.toArray(),
                };

                await api.post('/data', payload);

                this.$toast.open({
                    message: 'Successfully saved to cloud!',
                    type: 'is-success',
                });
            } catch (error) {
                const errorMessage = error.response?.data?.message || 'An unknown error occurred.';
                this.$toast.open({
                    message: `Failed to save to cloud: ${errorMessage}`,
                    type: 'is-danger',
                });
            }
        },

        fetchFromCloud() {
            this.$buefy.dialog.confirm({
                title: 'Fetch From Cloud',
                message: 'Are you sure you want to fetch data from the cloud? This will **overwrite all your local data**.',
                confirmText: 'Fetch and Overwrite',
                type: 'is-danger',
                onConfirm: async () => {
                    this.$toast.open({ message: 'Fetching from cloud...', type: 'is-info' });
                    try {
                        const response = await api.get('/data');
                        const data = response.data;

                        // Clear local DB
                        await db.tasks.clear();
                        await db.states.clear();
                        await db.blocks.clear();
                        await db.dashboards.clear();

                        // Populate local DB with fetched data
                        await db.dashboards.bulkAdd(data.dashboards);
                        await db.blocks.bulkAdd(data.blocks);
                        await db.tasks.bulkAdd(data.tasks);
                        await db.states.bulkAdd(data.states);

                        // Reload the app state from the new local data
                        await this.loadDashboards();

                        this.$toast.open({
                            message: 'Successfully fetched from cloud!',
                            type: 'is-success',
                        });
                    } catch (error) {
                        const errorMessage = error.response?.data?.message || 'An unknown error occurred.';
                        this.$toast.open({
                            message: `Failed to fetch from cloud: ${errorMessage}`,
                            type: 'is-danger',
                        });
                    }
                },
            });
        }
    },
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
