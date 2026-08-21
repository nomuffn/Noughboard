<template>
    <div class="tree flex flex-col min-w-[200px] max-w-[280px]">
        <Tree
            :value="tree"
            selectionMode="single"
            :selectionKeys="selectedTreeNode"
            @update:selectionKeys="onUpdateSelectionKeys"
            :expandedKeys="expandedKeys"
            @update:expandedKeys="$emit('update:expandedKeys', $event)"
            @node-expand="$emit('node-expand')"
            @node-collapse="$emit('node-collapse')"
            @node-select="onNodeSelect"
        >
            <template #default="slotProps">
                <div
                    class="flex items-center w-full justify-between"
                    :style="
                        !slotProps.node.children || slotProps.node.children.length === 0
                            ? 'margin-left: -35px'
                            : 'margin-left: -15px'
                    "
                >
                    <span class="mr-2 font-medium">{{ slotProps.node.label }}</span>
                    <Button
                        class="ml-auto p-button-text p-button-secondary p-button-sm !p-1"
                        icon="pi pi-cog"
                        @click.stop="$emit('edit-tree-node', slotProps.node)"
                    />
                </div>
            </template>
        </Tree>
        <Button
            class="self-center p-button-text mt-2"
            icon="pi pi-plus"
            label="Add Node"
            @click.stop="$emit('edit-tree-node', null)"
        />
    </div>
</template>

<script>
export default {
    props: {
        tree: {
            type: Array,
            required: true,
        },
        selectedTreeNode: {
            type: Object,
            default: () => ({}),
        },
        expandedKeys: {
            type: Object,
            default: () => ({}),
        },
    },
    emits: [
        'update:selectedTreeNode',
        'update:expandedKeys',
        'node-expand',
        'node-collapse',
        'node-select',
        'edit-tree-node',
    ],
    methods: {
        onUpdateSelectionKeys(keys) {
            this.$emit('update:selectedTreeNode', keys)
        },
        onNodeSelect(node) {
            if (node && node.key) {
                this.$emit('update:selectedTreeNode', { [node.key]: true })
                this.$emit('node-select', node)
            }
        },
    },
}
</script>
