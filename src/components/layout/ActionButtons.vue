<template>
    <div class="buttons flex mt-3 mx-4 p-3 rounded-md max-w-50 self-center">
        <Button
            class="m-3"
            icon="pi pi-plus"
            @click="$emit('add-block')"
            :disabled="!blocks.length"
        />
        <Button class="m-3" icon="pi pi-file-export" @click="$emit('export-db')" />
        <Button class="m-3" icon="pi pi-file-import" @click="$emit('import-db')" />
        <Button
            class="m-3"
            icon="pi pi-cog"
            @click="$emit('edit-dashboard')"
            :disabled="!blocks.length"
        />
        <Button
            class="m-3"
            icon="pi pi-plus"
            @click="$emit('edit-dashboard', true)"
            :disabled="!blocks.length"
        />

        <template v-if="user">
            <Button class="m-3" icon="pi pi-cloud-upload" @click="$emit('save-to-cloud')" />
            <Button class="m-3" icon="pi pi-cloud-download" @click="$emit('fetch-from-cloud')" />
        </template>
    </div>
</template>

<script>
export default {
    props: {
        user: {
            type: Object,
            default: null,
        },
        blocks: {
            type: Array,
            required: true,
        },
    },
    emits: [
        'add-block',
        'export-db',
        'import-db',
        'edit-dashboard',
        'save-to-cloud',
        'fetch-from-cloud',
    ],
};
</script>
