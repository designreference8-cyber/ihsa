const { contextBridge, ipcRenderer } = require('electron');

// Expose a safe API to the renderer process
contextBridge.exposeInMainWorld('api', {
  // We can add IPC events here if needed later (e.g. for native OS features)
  // For now, simple HTTP fetch calls will run securely from the renderer.
});
