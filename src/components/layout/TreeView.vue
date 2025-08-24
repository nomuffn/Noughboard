<template>
    <div class="tree flex flex-col">
        <Tree
            :value="tree"
            selectionMode="single"
            :selectionKeys="selectedTreeNode"
            @update:selectionKeys="$emit('update:selectedTreeNode', $event)"
            :expandedKeys="expandedKeys"
            @update:expandedKeys="$emit('update:expandedKeys', $event)"
            @node-expand="$emit('node-expand')"
            @node-collapse="$emit('node-collapse')"
            @node-select="$emit('node-select')"
        >
            <template #default="slotProps">
                <div
                    class="flex items-center"
                    :style="
                        slotProps.node.children == 0
                            ? 'margin-left: -35px'
                            : 'margin-left: -15px'
                    "
                >
                    <b class="mr-2 mb-1">{{ slotProps.node.label }}</b>
                    <Button
                        class="ml-auto p-button-text p-button-secondary"
                        icon="pi pi-cog"
                        @click.stop="$emit('edit-tree-node', slotProps.node)"
                    />
                </div>
            </template>
        </Tree>
        <Button
            class="self-center p-button-text"
            icon="pi pi-plus"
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
            required: true,
        },
        expandedKeys: {
            type: Object,
            required: true,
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
};
</script>
