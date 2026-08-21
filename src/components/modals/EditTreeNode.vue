<template>
    <div class="newTaskModal modal-card" style="width: auto; min-width: 400px">
        <header class="modal-card-head">
            <p class="modal-card-title">
                {{ treeNode ? `Edit Node: ${treeNode.label}` : 'New Tree Node' }}
            </p>
        </header>
        <section class="modal-card-body">
            <InputText label="Node Name" v-model="newNode.label"></InputText>
            <Checkbox label="Add as child node" v-model="createNew" :disabled="!treeNode" />
        </section>
        <footer class="modal-card-foot">
            <Button
                v-if="treeNode"
                :label="deleteSure ? 'Confirm Delete' : 'Delete'"
                class="mr-auto"
                type="is-danger"
                @click="deleteNode"
            />

            <Button label="Close" class="ml-auto" @click="$emit('close')" />
            <Button label="Save" class="ml-2" @click="save" :disabled="submitDisabled" />
        </footer>
    </div>
</template>

<script>
export default {
    props: {
        treeNode: {
            default: null,
        },
    },
    data() {
        return {
            deleteSure: false,
            createNew: false,
            newNode: structuredClone(this.treeNode) || {},
        }
    },
    created() {
        if (!this.treeNode) {
            this.newNode = { label: '' }
            this.createNew = true
        }
    },
    methods: {
        async save() {
            let emit = 'update'
            if (this.createNew) {
                emit = 'create'
                this.newNode.key = (Math.random() + 1).toString(36).substring(2)
                this.newNode.children = []
            }
            this.$emit(emit, this.newNode)
            this.$emit('close')
        },
        async deleteNode() {
            if (!this.deleteSure) return (this.deleteSure = true)
            this.$emit('delete', this.treeNode)
            this.$emit('close')
            this.deleteSure = false
        },
    },
    computed: {
        submitDisabled() {
            return !this.newNode?.label?.trim()?.length
        },
    },
}
</script>

<style lang="scss"></style>
