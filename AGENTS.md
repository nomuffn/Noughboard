# Project Documentation: Personal Dashboard

This document provides a comprehensive overview of the "Personal Dashboard" project, its architecture, and its core functionalities. It is intended to help developers and future AI agents understand the codebase and contribute effectively.

## 1. High-Level Overview

This project is a highly customizable, browser-based dashboard application. It allows users to create multiple personalized dashboards, each composed of various content blocks arranged in a draggable and resizable grid. All data is stored locally in the user's browser, making it a private and offline-first application.

### Core Concepts

-   **Dashboards**: The top-level containers for content. A user can have multiple dashboards (e.g., "Work", "Personal", "Projects") and switch between them.
-   **Blocks**: The fundamental units of content within a dashboard. Each block has a specific type and function (e.g., a text note, a to-do list, an image).
-   **Grid Layout**: Blocks are arranged on a dynamic grid that allows users to drag, drop, and resize them to create a layout that suits their needs.

## 2. Data Persistence (IndexedDB with Dexie.js)

The application uses **IndexedDB** for all data storage, managed via the **Dexie.js** library (`src/lib/db.js`). This means all user data is stored locally in the browser.

### Database Schema

The database is named `database` and contains the following tables (stores):

-   `dashboards`: Stores the configuration for each dashboard.
    -   `id`: Primary key.
    -   `title`: The name of the dashboard.
    -   `icon`: The icon for the dashboard.
    -   `encrypt`: A boolean indicating if the dashboard's content is encrypted.
    -   `useTree`: A boolean indicating if the dashboard uses the tree navigation feature.
    -   `tree`: An array of nodes for the tree navigation.
    -   ...and other configuration options.
-   `blocks`: Stores the data and layout for every block across all dashboards.
    -   `id`: Primary key.
    -   `i`: A unique identifier for the grid item.
    -   `x`, `y`, `w`, `h`: The position and size of the block in the grid.
    -   `type`: An object defining the block's type (e.g., `{ name: 'Note', code: 'text' }`).
    -   `dashboard`: The ID of the dashboard this block belongs to.
    -   `treeNode`: The key of the tree node this block is associated with (if any).
    -   `inputValues`: An object (or encrypted string) containing the block-specific data.
    -   ...and other display options like `transparent`, `blur`, etc.
-   `tasks`: Stores individual to-do items for the `tasksBlock`.
-   `states`: A generic table for storing historical data for certain blocks (e.g., the value history for a `counterBlock`).

### Data Management

-   **Export/Import**: The application provides functionality to export the entire database to a JSON file and import it back. This is handled in `src/views/Home.vue` in the `exportDb` and `importDb` methods.
-   **Reset**: A hard reset option is available to wipe all data and restore the application to its initial state.

## 3. Core Components and Functionality

The application is a Single-Page Application (SPA) with all functionality residing within the `Home.vue` view.

### `Home.vue` (`src/views/Home.vue`)

This is the main component of the application. It is responsible for:

-   Loading and managing dashboards.
-   Handling dashboard selection and navigation.
-   Managing the encryption state and password prompts.
-   Displaying the `BlocksWrapper` for the currently selected dashboard.
-   Orchestrating modals for editing dashboards, blocks, and tree nodes.

### The Block System

The block system is modular and central to the application's design.

1.  **`BlocksWrapper.vue` (`src/components/BlocksWrapper.vue`)**:
    -   Uses `vue-grid-layout` to render the grid of blocks.
    -   Receives the list of blocks for the current dashboard as a prop.
    -   For each block, it renders a `BasicBlock.vue` component.
    -   It saves the layout (position and size of blocks) to the database whenever it's updated.

2.  **`BasicBlock.vue` (`src/components/blocks/BasicBlock.vue`)**:
    -   Acts as a generic wrapper for every block.
    -   It contains common styling and options like transparency, blur, and padding.
    -   Crucially, it uses a dynamic `<component :is="...">` to load and render the *specific* block component (e.g., `textBlock.vue`, `tasksBlock.vue`) based on the `block.type.code`.
    -   It also handles the decryption of block data before passing it to the specific block component.

3.  **Specific Block Components (`src/components/blocks/*.vue`)**:
    -   These are the actual content components. Each one is responsible for its own logic and template.
    -   **`textBlock.vue`**: A rich-text editor using `vue2-editor`.
    -   **`tasksBlock.vue`**: A to-do list manager.
    -   **`imageBlock.vue`**: Displays an image from a given URL.
    -   **`counterBlock.vue`**: A simple counter with increment/decrement buttons and a history modal.
    -   **`twitchFeedBlock.vue`**: Integrates with the Twitch API (`src/lib/twitch.js`) to display live stream feeds.
    -   **`lambdaBlock.vue`**: A powerful block that allows the user to write and execute custom JavaScript code within the dashboard context, using a Prism editor for syntax highlighting.

### Encryption

-   Dashboards can be marked as encrypted.
-   If a dashboard is encrypted, the `inputValues` for each of its blocks are stored as an encrypted string in the database.
-   The encryption/decryption logic uses `crypto-js` and is located in `src/lib/encrypt.js`.
-   `Home.vue` manages the password state and prompts the user for it when needed. The password is held temporarily in memory and is not stored.

## 4. Technology Stack

-   **Framework**: Vue.js 2
-   **UI Libraries**:
    -   **PrimeVue**: Used for most UI components (Buttons, Dropdowns, Tree, etc.).
    -   **Buefy**: Used primarily for programmatic modals and toasts.
    -   **Tailwind CSS**: Used for utility-first styling.
-   **State Management**: Local component state. Vuex is installed but not used.
-   **Database**: Dexie.js (as an IndexedDB wrapper).
-   **Routing**: Vue Router (configured for a single home page).
-   **Grid System**: `vue-grid-layout`.
-   **Utilities**: `lodash`, `crypto-js`, `rxjs`.

## 5. How to Add a New Block Type

To add a new block type (e.g., a "weather" block):

1.  **Create the Vue Component**: Create a new file `src/components/blocks/weatherBlock.vue`. This component will receive an `input` prop with its data and should handle its own logic and presentation.
2.  **Register the Block**: In `src/components/blocks/index.js`, add the new block to the `allBlocks` array:
    ```javascript
    {
        name: 'Weather',
        code: 'weather',
    }
    ```
    The dynamic import system in this file will automatically make the component available to `BasicBlock.vue`.
3.  **Implement Edit/Input Logic**: In `EditBlockModal.vue`, you might need to add specific input fields for your new block type if it requires special configuration. The modal's `v-if` or `v-show` directives can be used to show fields relevant to the selected block type.
4.  **Done**: The new block type will now be available to be added to any dashboard via the "Add Block" modal.
